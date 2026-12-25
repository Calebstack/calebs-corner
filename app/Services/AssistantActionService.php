<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\JobListing;
use App\Models\Lead;
use App\Models\PendingAction;
use App\Models\Reminder;
use App\Models\StoredFile;
use App\Models\User;
use App\Services\Jobs\UrlJobSource;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class AssistantActionService
{
    public const ALLOWED_ACTIONS = [
        'fetch_email',
        'draft_reply',
        'send_email',
        'search_leads',
        'extract_lead_from_url',
        'export_leads_pdf',
        'schedule_followup',
        'add_job_from_url',
    ];

    public function __construct(
        private GmailService $gmail,
        private OsmLeadSearchService $osm,
        private WebPageFetcher $fetcher,
        private AiRouter $router,
        private UrlJobSource $jobSource
    ) {}

    public function systemPrompt(): string
    {
        return <<<'PROMPT'
You are Caleb's personal AI assistant inside Caleb's Corner. Be concise, helpful, and direct.

When the user asks you to perform one of the supported actions below, reply with normal helpful text AND append ONE optional fenced action block at the end:

```action
{"action":"<action_name>","params":{...}}
```

Whitelisted actions and params:
- fetch_email: {"query": "sender or search query", "max_results": 5}
- draft_reply: {"to": "email@example.com", "subject": "Re: ...", "body": "...", "thread_id": null, "in_reply_to": null}
- send_email: {"to": "email@example.com", "subject": "...", "body": "...", "thread_id": null, "in_reply_to": null, "lead_id": null, "job_listing_id": null}
- search_leads: {"city": "Austin", "category": "plumber"}
- extract_lead_from_url: {"url": "https://..."}
- export_leads_pdf: {"ids": [1, 2]}
- schedule_followup: {"lead_id": 1, "due_at": "2026-12-22 10:00:00", "type": "follow_up"}
- add_job_from_url: {"url": "https://..."}

Never claim an email has already been sent — sending actions are always queued for the user's manual approval.
PROMPT;
    }

    /**
     * @return array{clean_text: string, action: ?array{action: string, params: array<string, mixed>}}
     */
    public function parseReply(string $rawReply): array
    {
        if (preg_match('/```action\s*(\{.*?\})\s*```/is', $rawReply, $matches)) {
            $cleanText = trim(str_replace($matches[0], '', $rawReply));
            $decoded = json_decode($matches[1], true);

            if (
                json_last_error() === JSON_ERROR_NONE
                && is_array($decoded)
                && isset($decoded['action'])
                && in_array($decoded['action'], self::ALLOWED_ACTIONS, true)
                && is_array($decoded['params'] ?? [])
            ) {
                return [
                    'clean_text' => $cleanText !== '' ? $cleanText : "I've prepared the requested action.",
                    'action' => [
                        'action' => (string) $decoded['action'],
                        'params' => $decoded['params'] ?? [],
                    ],
                ];
            }
        }

        return ['clean_text' => trim($rawReply), 'action' => null];
    }

    /**
     * @param  array{action: string, params: array<string, mixed>}  $actionData
     * @return array{summary: ?string, pending_action: ?PendingAction}
     */
    public function handleAction(array $actionData, User $user, Conversation $conversation): array
    {
        $action = $actionData['action'];
        $params = $actionData['params'];

        // Actions that send or leave the app must wait for explicit approval
        if (in_array($action, ['send_email', 'draft_reply'], true)) {
            $pending = PendingAction::create([
                'type' => $action,
                'payload' => $params,
                'status' => 'pending',
                'conversation_id' => $conversation->id,
            ]);

            return [
                'summary' => $action === 'send_email'
                    ? 'Queued for approval: review the card below before anything is sent.'
                    : 'Draft queued for approval: click Approve to save it as a Gmail draft.',
                'pending_action' => $pending,
            ];
        }

        return match ($action) {
            'fetch_email' => ['summary' => $this->runFetchEmail($user, $params), 'pending_action' => null],
            'search_leads' => ['summary' => $this->runSearchLeads($params), 'pending_action' => null],
            'extract_lead_from_url' => ['summary' => $this->runExtractLead($params), 'pending_action' => null],
            'export_leads_pdf' => ['summary' => $this->runExportLeadsPdf($params), 'pending_action' => null],
            'schedule_followup' => ['summary' => $this->runScheduleFollowup($params), 'pending_action' => null],
            'add_job_from_url' => ['summary' => $this->runAddJob($params), 'pending_action' => null],
            default => ['summary' => null, 'pending_action' => null],
        };
    }

    /**
     * Execute an approved pending action. Never runs unless status is pending or approved.
     *
     * @return array{ok: bool, message: string}
     */
    public function approve(PendingAction $pendingAction, User $user): array
    {
        if (! in_array($pendingAction->status, ['pending', 'approved'], true)) {
            return ['ok' => false, 'message' => "Action is already {$pendingAction->status}."];
        }

        $pendingAction->update(['status' => 'approved']);
        $payload = $pendingAction->payload ?? [];

        try {
            if (in_array($pendingAction->type, ['send_email', 'send_followup'], true)) {
                if ($pendingAction->type === 'send_followup' && ! empty($payload['lead_id'])) {
                    $lead = Lead::find($payload['lead_id']);
                    if ($lead && in_array($lead->status, ['replied', 'closed'], true)) {
                        $pendingAction->update(['status' => 'rejected']);

                        return ['ok' => false, 'message' => 'Follow-up cancelled because this lead has already replied or is closed.'];
                    }
                }

                $account = $this->gmail->getActiveAccount($user);
                if (! $account) {
                    throw new \RuntimeException('No active Gmail account connected. Connect one in Settings first.');
                }

                $to = (string) ($payload['to'] ?? '');
                if ($to === '' && ! empty($payload['lead_id'])) {
                    $to = (string) (Lead::find($payload['lead_id'])?->email ?? '');
                }
                if ($to === '') {
                    throw new \RuntimeException('Recipient email address is missing.');
                }

                $subject = (string) ($payload['subject'] ?? 'Following up');
                $body = (string) ($payload['body'] ?? '');
                $includeSignature = array_key_exists('include_signature', $payload)
                    ? (bool) $payload['include_signature']
                    : true;

                $this->gmail->sendMessage(
                    $account,
                    $to,
                    $subject,
                    $body,
                    $payload['thread_id'] ?? null,
                    $payload['in_reply_to'] ?? null,
                    isset($payload['lead_id']) ? (int) $payload['lead_id'] : null,
                    isset($payload['job_listing_id']) ? (int) $payload['job_listing_id'] : null,
                    $includeSignature
                );

                if (! empty($payload['reminder_id'])) {
                    Reminder::whereKey($payload['reminder_id'])->update(['status' => 'done']);
                }

                if (! empty($payload['lead_id'])) {
                    Lead::whereKey($payload['lead_id'])
                        ->whereNotIn('status', ['replied', 'closed'])
                        ->update(['status' => 'messaged', 'messaged_at' => now()]);
                }

                $pendingAction->update(['status' => 'executed']);

                return ['ok' => true, 'message' => "Email sent to {$to} via {$account->email}."];
            }

            if ($pendingAction->type === 'draft_reply') {
                $account = $this->gmail->getActiveAccount($user);
                if (! $account) {
                    throw new \RuntimeException('No active Gmail account connected.');
                }

                $includeSignature = array_key_exists('include_signature', $payload)
                    ? (bool) $payload['include_signature']
                    : true;

                $this->gmail->createDraft(
                    $account,
                    (string) ($payload['to'] ?? ''),
                    (string) ($payload['subject'] ?? '(no subject)'),
                    (string) ($payload['body'] ?? ''),
                    $payload['thread_id'] ?? null,
                    $payload['in_reply_to'] ?? null,
                    $includeSignature
                );

                $pendingAction->update(['status' => 'executed']);

                return ['ok' => true, 'message' => 'Gmail draft created.'];
            }

            throw new \RuntimeException("Unsupported action type: {$pendingAction->type}");
        } catch (\Throwable $e) {
            $pendingAction->update([
                'status' => 'failed',
                'payload' => array_merge($payload, ['last_error' => $e->getMessage()]),
            ]);

            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function reject(PendingAction $pendingAction): void
    {
        if ($pendingAction->status === 'pending') {
            $pendingAction->update(['status' => 'rejected']);
        }
    }

    private function runFetchEmail(User $user, array $params): string
    {
        $account = $this->gmail->getActiveAccount($user);
        if (! $account) {
            return 'No Gmail account is connected yet. Connect one in Settings.';
        }

        try {
            $messages = $this->gmail->searchMessages(
                $account,
                (string) ($params['query'] ?? ''),
                (int) ($params['max_results'] ?? 3)
            );

            if ($messages === []) {
                return "No matching emails found in {$account->email}.";
            }

            $lines = ["Latest matching email(s) from {$account->email}:"];
            foreach ($messages as $msg) {
                $lines[] = "- {$msg['subject']} | From: {$msg['from']} | Date: {$msg['date']}\n  ".str($msg['body'] ?: $msg['snippet'])->limit(300);
            }

            return implode("\n", $lines);
        } catch (\Throwable $e) {
            return 'Could not fetch emails: '.$e->getMessage();
        }
    }

    private function runSearchLeads(array $params): string
    {
        $city = (string) ($params['city'] ?? '');
        $category = (string) ($params['category'] ?? '');
        if ($city === '' || $category === '') {
            return 'Please specify both a city and category to search OpenStreetMap leads.';
        }

        $result = $this->osm->searchAndSave($city, $category);
        if ($result['error']) {
            return 'OSM search failed: '.$result['error'];
        }

        return "Checked {$result['checked']} OSM candidate(s) and saved {$result['saved']} new lead(s). OpenStreetMap data is incomplete, so verify 'No website listed - verify'.";
    }

    private function runExtractLead(array $params): string
    {
        $url = (string) ($params['url'] ?? '');
        if ($url === '') {
            return 'No URL provided for lead extraction.';
        }

        try {
            $text = $this->fetcher->fetchText($url);
            $extraction = $this->router->extractJson([
                ['role' => 'system', 'content' => 'Extract business lead details from the page text. Return ONLY JSON with keys: business_name, niche, email, phone, facebook_url, city, address. Use null for missing values.'],
                ['role' => 'user', 'content' => "URL: {$url}\n\nText:\n{$text}"],
            ]);

            if (! is_array($extraction['result']) || empty($extraction['result']['business_name'])) {
                return 'Could not extract a business lead from that link.';
            }

            $data = $extraction['result'];
            $isYelp = str_contains(strtolower($url), 'yelp.');
            $isFb = str_contains(strtolower($url), 'facebook.');

            $lead = Lead::create([
                'business_name' => (string) $data['business_name'],
                'niche' => $data['niche'] ?? null,
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'yelp_url' => $isYelp ? $url : null,
                'facebook_url' => $isFb ? $url : ($data['facebook_url'] ?? null),
                'website' => (! $isYelp && ! $isFb) ? $url : null,
                'source' => 'pasted_link',
                'city' => $data['city'] ?? null,
                'address' => $data['address'] ?? null,
                'status' => 'new',
            ]);

            return "Saved lead: {$lead->business_name} (#{$lead->id}).";
        } catch (\Throwable $e) {
            return 'Lead extraction failed: '.$e->getMessage();
        }
    }

    private function runExportLeadsPdf(array $params): string
    {
        $ids = array_values(array_filter(array_map('intval', (array) ($params['ids'] ?? []))));
        $leads = $ids !== [] ? Lead::whereIn('id', $ids)->get() : Lead::latest()->limit(50)->get();

        if ($leads->isEmpty()) {
            return 'No leads found to export.';
        }

        $pdf = Pdf::loadView('pdf.leads', compact('leads'));
        $path = 'exports/leads-'.now()->format('YmdHis').'.pdf';
        Storage::disk('local')->put($path, $pdf->output());

        $file = StoredFile::create([
            'name' => basename($path),
            'path' => $path,
            'mime' => 'application/pdf',
            'size' => Storage::disk('local')->size($path),
            'source' => 'lead_export',
        ]);

        return "Exported {$leads->count()} lead(s) to PDF: {$file->name}. View it on the Files page.";
    }

    private function runScheduleFollowup(array $params): string
    {
        $lead = Lead::find((int) ($params['lead_id'] ?? 0));
        if (! $lead) {
            return 'Could not find that lead to schedule a follow-up.';
        }

        $dueAt = now()->addDays(3);
        if (! empty($params['due_at'])) {
            try {
                $dueAt = \Carbon\Carbon::parse((string) $params['due_at']);
            } catch (\Throwable) {
                $dueAt = now()->addDays(3);
            }
        }

        $reminder = Reminder::create([
            'lead_id' => $lead->id,
            'due_at' => $dueAt,
            'type' => (string) ($params['type'] ?? 'follow_up'),
            'status' => 'waiting',
        ]);

        return "Scheduled follow-up for {$lead->business_name} on {$reminder->due_at->format('M j, Y H:i')}.";
    }

    private function runAddJob(array $params): string
    {
        $url = (string) ($params['url'] ?? '');
        if ($url === '') {
            return 'No job URL provided.';
        }

        try {
            $data = $this->jobSource->fetch($url);
            $job = JobListing::create([
                'title' => $data['title'] ?: 'Untitled Role',
                'company' => $data['company'] ?: 'Unknown Company',
                'url' => $url,
                'source' => $data['source'],
                'location' => $data['location'],
                'status' => 'saved',
                'notes' => $data['description'],
            ]);

            return "Saved job: {$job->title} at {$job->company}.";
        } catch (\Throwable $e) {
            return 'Job extraction failed: '.$e->getMessage();
        }
    }
}

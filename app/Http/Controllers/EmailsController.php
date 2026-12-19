<?php

namespace App\Http\Controllers;

use App\Models\PendingAction;
use App\Services\AiRouter;
use App\Services\GmailService;
use Illuminate\Http\Request;

class EmailsController extends Controller
{
    public function index(Request $request, GmailService $gmail)
    {
        $activeAccount = $gmail->getActiveAccount($request->user());
        $query = trim((string) $request->query('q', ''));
        $forceRefresh = $request->boolean('refresh');
        $messages = [];
        $selected = null;
        $error = null;

        if ($activeAccount && ! $activeAccount->needs_reconnect) {
            try {
                $messages = $gmail->searchMessages($activeAccount, $query, 15, $forceRefresh, true);
                if ($request->filled('message')) {
                    $selected = $gmail->getMessage($activeAccount, (string) $request->query('message'), $forceRefresh);
                }
            } catch (\Throwable $e) {
                $error = $e->getMessage();
            }
        }

        $pendingEmailActions = PendingAction::whereIn('type', ['send_email', 'send_followup', 'draft_reply'])
            ->where('status', 'pending')
            ->latest()
            ->get();

        return view('app.emails.index', compact('activeAccount', 'messages', 'selected', 'query', 'error', 'pendingEmailActions'));
    }

    public function aiAssist(Request $request, GmailService $gmail, AiRouter $router)
    {
        $data = $request->validate([
            'prompt' => ['required', 'string', 'max:4000'],
            'message_id' => ['nullable', 'string', 'max:255'],
            'queue' => ['nullable', 'boolean'],
        ]);

        $emailContext = null;
        $account = $gmail->getActiveAccount($request->user());

        if (! empty($data['message_id']) && $account && ! $account->needs_reconnect) {
            try {
                $emailContext = $gmail->getMessage($account, $data['message_id']);
            } catch (\Throwable) {
                $emailContext = null;
            }
        }

        $contextBlock = $emailContext
            ? "Current open email:\nFrom: {$emailContext['from']}\nTo: {$emailContext['to']}\nDate: {$emailContext['date']}\nSubject: {$emailContext['subject']}\nBody:\n".str($emailContext['body'] ?: $emailContext['snippet'])->limit(6000)
            : 'No email is currently open (compose mode).';

        $extraction = $router->extractJson([
            [
                'role' => 'system',
                'content' => 'You are Caleb\'s email assistant. Fulfill the user\'s request using the open email context if provided. Return ONLY a JSON object with keys: summary (string, short response or summary for Caleb), to (string or null, recipient email), subject (string or null), body (string or null, plain-text email draft ready to send). Never claim an email was already sent.',
            ],
            [
                'role' => 'user',
                'content' => "{$contextBlock}\n\nUser instruction:\n{$data['prompt']}",
            ],
        ]);

        if (! is_array($extraction['result'])) {
            return response()->json([
                'ok' => false,
                'error' => $extraction['error'] ?? 'All AI providers are unavailable. Check your API keys in .env.',
            ], 502);
        }

        $result = $extraction['result'];
        $to = $result['to'] ?? null;
        if (! $to && $emailContext) {
            $to = preg_match('/<([^>]+)>/', $emailContext['from'], $m) ? $m[1] : $emailContext['from'];
        }
        $subject = $result['subject'] ?? ($emailContext ? 'Re: '.preg_replace('/^Re:\s*/i', '', $emailContext['subject']) : null);
        $body = $result['body'] ?? null;
        $summary = $result['summary'] ?? 'Draft ready.';

        $pendingAction = null;
        if (! empty($data['queue']) && $to && filter_var($to, FILTER_VALIDATE_EMAIL) && $body) {
            $action = PendingAction::create([
                'type' => 'send_email',
                'payload' => [
                    'to' => $to,
                    'subject' => $subject ?: '(no subject)',
                    'body' => $body,
                    'thread_id' => $emailContext['thread_id'] ?? null,
                    'in_reply_to' => $emailContext['message_id_header'] ?? null,
                ],
                'status' => 'pending',
            ]);
            $pendingAction = [
                'id' => $action->id,
                'to' => $to,
                'subject' => $subject ?: '(no subject)',
            ];
        }

        return response()->json([
            'ok' => true,
            'provider' => $extraction['provider'],
            'summary' => (string) $summary,
            'to' => $to,
            'subject' => $subject,
            'body' => $body,
            'queued' => $pendingAction,
        ]);
    }

    public function draft(Request $request, GmailService $gmail)
    {
        $data = $request->validate([
            'to' => ['required', 'email'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:30000'],
            'thread_id' => ['nullable', 'string', 'max:255'],
            'in_reply_to' => ['nullable', 'string', 'max:255'],
            'include_signature' => ['nullable', 'boolean'],
        ]);

        $account = $gmail->getActiveAccount($request->user());
        if (! $account) {
            return back()->with('error', 'Connect a Gmail account in Settings first.');
        }

        try {
            $gmail->createDraft(
                $account,
                $data['to'],
                $data['subject'],
                $data['body'],
                $data['thread_id'] ?? null,
                $data['in_reply_to'] ?? null,
                $request->boolean('include_signature', true)
            );

            return back()->with('success', "Draft saved in {$account->email}.");
        } catch (\Throwable $e) {
            return back()->with('error', 'Could not create draft: '.$e->getMessage());
        }
    }

    public function queueSend(Request $request)
    {
        $data = $request->validate([
            'to' => ['required', 'email'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:30000'],
            'thread_id' => ['nullable', 'string', 'max:255'],
            'in_reply_to' => ['nullable', 'string', 'max:255'],
            'lead_id' => ['nullable', 'integer', 'exists:leads,id'],
            'job_listing_id' => ['nullable', 'integer', 'exists:job_listings,id'],
            'include_signature' => ['nullable', 'boolean'],
        ]);

        $data['include_signature'] = $request->boolean('include_signature', true);

        PendingAction::create([
            'type' => 'send_email',
            'payload' => $data,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Email queued for approval. Review and click Approve to send.');
    }
}

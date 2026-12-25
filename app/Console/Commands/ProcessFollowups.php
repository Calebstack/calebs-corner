<?php

namespace App\Console\Commands;

use App\Models\PendingAction;
use App\Models\Reminder;
use App\Services\AiRouter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

#[Signature('app:process-followups')]
#[Description('Draft follow-up emails for due reminders and queue them for approval')]
class ProcessFollowups extends Command
{
    public function handle(AiRouter $router): int
    {
        $lock = Cache::lock('commands:process-followups', 300);
        if (! $lock->get()) {
            $this->info('Follow-up processing already running.');

            return self::SUCCESS;
        }

        $count = 0;

        try {
            Reminder::where('status', 'waiting')
                ->where('due_at', '<=', now())
                ->with('lead')
                ->chunkById(50, function ($reminders) use (&$count, $router): void {
                    foreach ($reminders as $reminder) {
                        if (! $reminder->lead || in_array($reminder->lead->status, ['replied', 'closed'], true)) {
                            continue;
                        }

                        $history = $reminder->lead->outreachLogs()
                            ->latest('sent_at')
                            ->limit(10)
                            ->get()
                            ->reverse()
                            ->map(fn ($log) => '['.($log->direction ?? 'outbound').'] '.($log->subject ? "{$log->subject}: " : '').$log->body)
                            ->implode("\n");

                        $result = $router->chat([
                            ['role' => 'system', 'content' => 'Draft a concise, friendly, personalized follow-up email body in plain text. Do not include commentary.'],
                            ['role' => 'user', 'content' => "Business: {$reminder->lead->business_name}\nNiche: {$reminder->lead->niche}\nCity: {$reminder->lead->city}\nEarlier outreach:\n".($history ?: '(none yet)')],
                        ]);

                        if ($result['text'] === '') {
                            continue;
                        }

                        $reminder->update([
                            'status' => 'drafted',
                            'draft_body' => $result['text'],
                        ]);

                        PendingAction::create([
                            'type' => 'send_followup',
                            'payload' => [
                                'reminder_id' => $reminder->id,
                                'lead_id' => $reminder->lead_id,
                                'to' => $reminder->lead->email,
                                'subject' => 'Following up - '.$reminder->lead->business_name,
                                'body' => $result['text'],
                            ],
                            'status' => 'pending',
                        ]);

                        $count++;
                    }
                });
        } finally {
            $lock->release();
        }

        $this->info("Processed {$count} follow-up reminder(s).");

        return self::SUCCESS;
    }
}

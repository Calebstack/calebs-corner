<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use App\Models\PendingAction;
use App\Models\Reminder;
use App\Services\AiRouter;

#[Signature('app:process-followups')]
#[Description('Command description')]
class ProcessFollowups extends Command
{
    public function handle(AiRouter $router)
    {
        $count = 0;
        Reminder::where('status', 'waiting')->where('due_at', '<=', now())->with('lead')->chunkById(50, function ($reminders) use (&$count, $router) {
            foreach ($reminders as $reminder) {
                $history = $reminder->lead->outreachLogs()->latest()->limit(10)->get()->map(fn ($log) => $log->body)->implode("\n");
                $result = $router->chat([
                    ['role' => 'system', 'content' => 'Draft a concise, personalized follow-up email.'],
                    ['role' => 'user', 'content' => "Lead: {$reminder->lead->business_name}\nEarlier outreach:\n{$history}"],
                ]);
                if ($result['text']) {
                    $reminder->update(['status' => 'drafted', 'draft_body' => $result['text']]);
                    PendingAction::create([
                        'type' => 'send_followup',
                        'payload' => ['reminder_id' => $reminder->id, 'lead_id' => $reminder->lead_id, 'body' => $result['text']],
                        'status' => 'pending',
                    ]);
                    $count++;
                }
            }
        });
        $this->info("Processed {$count} follow-up reminder(s).");
        return self::SUCCESS;
    }
}

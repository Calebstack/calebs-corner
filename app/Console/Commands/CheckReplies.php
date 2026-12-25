<?php

namespace App\Console\Commands;

use App\Models\Lead;
use App\Models\PendingAction;
use App\Services\GmailService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

#[Signature('app:check-replies')]
#[Description('Check Gmail threads for replies or bounces on messaged leads')]
class CheckReplies extends Command
{
    public function handle(GmailService $gmail): int
    {
        $lock = Cache::lock('commands:check-replies', 300);
        if (! $lock->get()) {
            $this->info('Reply check already running.');

            return self::SUCCESS;
        }

        $replies = 0;
        $bounces = 0;

        try {
            Lead::where('status', 'messaged')
                ->whereHas('outreachLogs', function ($q): void {
                    $q->where('direction', 'outbound')
                        ->whereNotNull('thread_id')
                        ->where('thread_id', '!=', '');
                })
                ->chunkById(50, function ($leads) use ($gmail, &$replies, &$bounces): void {
                    foreach ($leads as $lead) {
                        $log = $lead->outreachLogs()
                            ->where('direction', 'outbound')
                            ->whereNotNull('thread_id')
                            ->where('thread_id', '!=', '')
                            ->with('connectedEmail')
                            ->latest('sent_at')
                            ->latest('id')
                            ->first();

                        if (! $log || ! $log->connectedEmail) {
                            continue;
                        }

                        try {
                            $thread = $gmail->getThread($log->connectedEmail, (string) $log->thread_id);
                        } catch (\Throwable $e) {
                            Log::warning('Failed to check Gmail thread for lead reply.', [
                                'lead_id' => $lead->id,
                                'thread_id' => $log->thread_id,
                                'connected_email_id' => $log->connected_email_id,
                                'error' => $e->getMessage(),
                            ]);

                            continue;
                        }

                        $messages = $this->laterMessages(
                            (array) ($thread['messages'] ?? []),
                            $log->gmail_message_id,
                            $log->sent_at?->getTimestamp()
                        );

                        $ownEmail = strtolower(trim((string) $log->connectedEmail->email));

                        foreach ($messages as $message) {
                            $headers = $this->headerMap($message);
                            $senderEmail = $this->extractEmail($headers['from'] ?? '');

                            if ($senderEmail === '' || $senderEmail === $ownEmail) {
                                continue;
                            }

                            if ($this->isBounce($senderEmail)) {
                                $noteLine = '[Bounce detected '.now()->format('Y-m-d').']: '.$senderEmail;
                                $existingNotes = trim((string) $lead->notes);
                                $lead->update([
                                    'notes' => $existingNotes !== '' ? $existingNotes."\n".$noteLine : $noteLine,
                                ]);
                                $lead->reminders()->whereIn('status', ['waiting', 'drafted'])->update(['status' => 'cancelled']);
                                $bounces++;
                                break;
                            }

                            if ($this->isAutoReply($headers)) {
                                continue;
                            }

                            $lead->update(['status' => 'replied']);
                            $lead->reminders()->whereIn('status', ['waiting', 'drafted'])->update(['status' => 'done']);
                            PendingAction::where('type', 'send_followup')
                                ->where('status', 'pending')
                                ->get()
                                ->filter(fn (PendingAction $action): bool => (int) ($action->payload['lead_id'] ?? 0) === $lead->id)
                                ->each(fn (PendingAction $action) => $action->update(['status' => 'rejected']));

                            $replies++;
                            break;
                        }
                    }
                });
        } finally {
            $lock->release();
        }

        $this->info("Checked replies: {$replies} reply(ies), {$bounces} bounce(s).");

        return self::SUCCESS;
    }

    /**
     * @param  array<int, array<string, mixed>>  $messages
     * @return array<int, array<string, mixed>>
     */
    private function laterMessages(array $messages, ?string $outboundMessageId, ?int $sentAtTimestamp): array
    {
        if ($outboundMessageId) {
            foreach ($messages as $idx => $msg) {
                if ((string) ($msg['id'] ?? '') === $outboundMessageId) {
                    return array_slice($messages, $idx + 1);
                }
            }
        }

        if ($sentAtTimestamp !== null) {
            $sentMs = $sentAtTimestamp * 1000;
            $filtered = array_values(array_filter(
                $messages,
                fn (array $msg): bool => ! isset($msg['internalDate']) || (int) $msg['internalDate'] > $sentMs
            ));

            if ($filtered !== []) {
                return $filtered;
            }
        }

        return $messages;
    }

    /**
     * @param  array<string, mixed>  $message
     * @return array<string, string>
     */
    private function headerMap(array $message): array
    {
        $map = [];
        foreach ((array) data_get($message, 'payload.headers', []) as $header) {
            $name = strtolower(trim((string) ($header['name'] ?? '')));
            if ($name !== '') {
                $map[$name] = (string) ($header['value'] ?? '');
            }
        }

        return $map;
    }

    private function extractEmail(string $fromHeader): string
    {
        if (preg_match('/<([^>]+)>/', $fromHeader, $matches)) {
            return strtolower(trim($matches[1]));
        }

        return strtolower(trim($fromHeader));
    }

    private function isBounce(string $senderEmail): bool
    {
        return str_contains($senderEmail, 'mailer-daemon') || str_contains($senderEmail, 'postmaster');
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function isAutoReply(array $headers): bool
    {
        $autoSubmitted = strtolower(trim((string) ($headers['auto-submitted'] ?? '')));
        if ($autoSubmitted !== '' && $autoSubmitted !== 'no') {
            return true;
        }

        $precedence = strtolower(trim((string) ($headers['precedence'] ?? '')));

        return in_array($precedence, ['bulk', 'junk', 'list', 'auto_reply'], true);
    }
}

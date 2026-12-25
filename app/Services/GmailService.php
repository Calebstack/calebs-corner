<?php

namespace App\Services;

use App\Models\ConnectedEmail;
use App\Models\OutreachLog;
use App\Models\User;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class GmailService
{
    private const API_BASE = 'https://gmail.googleapis.com/gmail/v1/users/me';

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    public function getActiveAccount(User $user): ?ConnectedEmail
    {
        return $user->connectedEmails()
            ->where('is_active', true)
            ->first()
            ?? $user->connectedEmails()->latest()->first();
    }

    public function ensureValidToken(ConnectedEmail $account): string
    {
        if (
            $account->access_token
            && $account->token_expires_at
            && $account->token_expires_at->gt(now()->addMinutes(2))
        ) {
            return (string) $account->access_token;
        }

        if (! $account->refresh_token) {
            $account->update(['needs_reconnect' => true]);
            throw new \RuntimeException("Gmail account {$account->email} needs to be reconnected.");
        }

        $response = Http::timeout(20)->asForm()->post(self::TOKEN_URL, [
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'refresh_token' => (string) $account->refresh_token,
            'grant_type' => 'refresh_token',
        ]);

        if (! $response->successful() || ! $response->json('access_token')) {
            $account->update(['needs_reconnect' => true]);
            throw new \RuntimeException("Failed to refresh token for {$account->email}. Please reconnect it in Settings.");
        }

        $account->update([
            'access_token' => (string) $response->json('access_token'),
            'token_expires_at' => now()->addSeconds((int) $response->json('expires_in', 3600)),
            'needs_reconnect' => false,
        ]);

        return (string) $account->access_token;
    }

    /**
     * Fetch message list using lightweight metadata requests in parallel, with caching.
     *
     * @return array<int, array<string, mixed>>
     */
    public function searchMessages(
        ConnectedEmail $account,
        string $query = '',
        int $maxResults = 15,
        bool $forceRefresh = false,
        bool $metadataOnly = false
    ): array {
        $normalizedQuery = trim($query);
        $limit = max(1, min(50, $maxResults));
        $cacheKey = sprintf(
            'gmail:list:%d:%s:%d:%s',
            $account->id,
            md5($normalizedQuery),
            $limit,
            $metadataOnly ? 'meta' : 'full'
        );

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, now()->addMinutes(2), function () use ($account, $normalizedQuery, $limit, $metadataOnly): array {
            $token = $this->ensureValidToken($account);

            $params = ['maxResults' => $limit];
            if ($normalizedQuery !== '') {
                $params['q'] = $normalizedQuery;
            }

            $response = Http::timeout(15)
                ->withToken($token)
                ->get(self::API_BASE.'/messages', $params);

            $response->throw();

            $ids = collect($response->json('messages', []))
                ->pluck('id')
                ->filter()
                ->map(fn ($id) => (string) $id)
                ->values()
                ->all();

            if ($ids === []) {
                return [];
            }

            $format = $metadataOnly ? 'metadata' : 'full';
            $responses = Http::pool(function (Pool $pool) use ($ids, $token, $format) {
                $calls = [];
                foreach ($ids as $id) {
                    $url = self::API_BASE.'/messages/'.urlencode($id);
                    $queryParams = $format === 'metadata'
                        ? [
                            'format' => 'metadata',
                            'metadataHeaders' => ['Subject', 'From', 'To', 'Date', 'Message-ID'],
                        ]
                        : ['format' => 'full'];

                    $calls[$id] = $pool->as($id)
                        ->timeout(15)
                        ->withToken($token)
                        ->get($url, $queryParams);
                }

                return $calls;
            });

            $messages = [];
            foreach ($ids as $id) {
                $itemResponse = $responses[$id] ?? null;
                if (! $itemResponse instanceof \Illuminate\Http\Client\Response || ! $itemResponse->successful()) {
                    continue;
                }
                $messages[] = $this->parseMessagePayload((array) $itemResponse->json(), $id, $metadataOnly);
            }

            return $messages;
        });
    }

    /**
     * @return array{id: string, thread_id: ?string, subject: string, from: string, to: string, date: string, message_id_header: ?string, snippet: string, body: string, body_html: string}
     */
    public function getMessage(ConnectedEmail $account, string $messageId, bool $forceRefresh = false): array
    {
        $cacheKey = sprintf('gmail:msg:v2:%d:%s', $account->id, $messageId);

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($account, $messageId): array {
            $token = $this->ensureValidToken($account);

            $response = Http::timeout(15)
                ->withToken($token)
                ->get(self::API_BASE.'/messages/'.urlencode($messageId), ['format' => 'full']);

            $response->throw();

            return $this->parseMessagePayload((array) $response->json(), $messageId, false);
        });
    }

    /**
     * Fetch a Gmail thread's messages with metadata headers for reply/bounce inspection.
     *
     * @return array<string, mixed>
     */
    public function getThread(ConnectedEmail $account, string $threadId): array
    {
        $token = $this->ensureValidToken($account);

        $response = Http::timeout(15)
            ->withToken($token)
            ->get(self::API_BASE.'/threads/'.urlencode($threadId), [
                'format' => 'metadata',
                'metadataHeaders' => ['From', 'To', 'Subject', 'Date', 'Auto-Submitted', 'Precedence'],
            ]);

        $response->throw();

        return (array) $response->json();
    }

    /**
     * @return array{id: ?string, thread_id: ?string}
     */
    public function createDraft(
        ConnectedEmail $account,
        string $to,
        string $subject,
        string $body,
        ?string $threadId = null,
        ?string $inReplyTo = null,
        bool $includeSignature = true
    ): array {
        $token = $this->ensureValidToken($account);
        $raw = $this->buildMimeMessage($account, $to, $subject, $body, $inReplyTo, $includeSignature);

        $message = ['raw' => $raw];
        if ($threadId) {
            $message['threadId'] = $threadId;
        }

        $response = Http::timeout(20)
            ->withToken($token)
            ->post(self::API_BASE.'/drafts', ['message' => $message]);

        $response->throw();

        return [
            'id' => $response->json('id'),
            'thread_id' => $response->json('message.threadId'),
        ];
    }

    /**
     * @return array{id: ?string, thread_id: ?string}
     */
    public function sendMessage(
        ConnectedEmail $account,
        string $to,
        string $subject,
        string $body,
        ?string $threadId = null,
        ?string $inReplyTo = null,
        ?int $leadId = null,
        ?int $jobListingId = null,
        bool $includeSignature = true
    ): array {
        $token = $this->ensureValidToken($account);
        $raw = $this->buildMimeMessage($account, $to, $subject, $body, $inReplyTo, $includeSignature);

        $payload = ['raw' => $raw];
        if ($threadId) {
            $payload['threadId'] = $threadId;
        }

        $response = Http::timeout(20)
            ->withToken($token)
            ->post(self::API_BASE.'/messages/send', $payload);

        $response->throw();

        $gmailMessageId = $response->json('id');
        $resultThreadId = $response->json('threadId') ?? $threadId;

        OutreachLog::create([
            'lead_id' => $leadId,
            'job_listing_id' => $jobListingId,
            'connected_email_id' => $account->id,
            'direction' => 'outbound',
            'subject' => $subject,
            'body' => $body,
            'sent_at' => now(),
            'gmail_message_id' => $gmailMessageId,
            'thread_id' => $resultThreadId,
        ]);

        // Clear cached inbox list for this account so sent/updated threads refresh cleanly
        Cache::forget(sprintf('gmail:list:%d:%s:%d:meta', $account->id, md5(''), 15));

        return [
            'id' => $gmailMessageId,
            'thread_id' => $resultThreadId,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{id: string, thread_id: ?string, subject: string, from: string, to: string, date: string, message_id_header: ?string, snippet: string, body: string, body_html: string}
     */
    private function parseMessagePayload(array $data, string $fallbackId, bool $metadataOnly): array
    {
        $headers = collect(data_get($data, 'payload.headers', []))
            ->mapWithKeys(fn ($header) => [strtolower((string) ($header['name'] ?? '')) => (string) ($header['value'] ?? '')]);

        $payload = (array) ($data['payload'] ?? []);
        $bodyHtml = $metadataOnly ? '' : $this->extractHtml($payload);
        $bodyText = $metadataOnly ? '' : $this->extractPlainText($payload);

        if (! $metadataOnly && $bodyText === '' && $bodyHtml !== '') {
            $bodyText = $this->htmlToPlainText($bodyHtml);
        }

        return [
            'id' => (string) ($data['id'] ?? $fallbackId),
            'thread_id' => $data['threadId'] ?? null,
            'subject' => $headers->get('subject', '(no subject)'),
            'from' => $headers->get('from', ''),
            'to' => $headers->get('to', ''),
            'date' => $headers->get('date', ''),
            'message_id_header' => $headers->get('message-id') ?: null,
            'snippet' => (string) ($data['snippet'] ?? ''),
            'body' => $bodyText,
            'body_html' => $bodyHtml,
        ];
    }

    private function buildMimeMessage(
        ConnectedEmail $account,
        string $to,
        string $subject,
        string $body,
        ?string $inReplyTo = null,
        bool $includeSignature = true
    ): string {
        $clean = fn (string $v): string => str_replace(["\r", "\n"], ' ', trim($v));
        $encodedSubject = '=?UTF-8?B?'.base64_encode($clean($subject)).'?=';
        $signature = $includeSignature ? trim((string) ($account->user?->email_signature_html ?? '')) : '';
        $normalizedBody = str_replace(["\r\n", "\r"], "\n", $body);
        $plainBody = trim($normalizedBody).($signature !== '' ? "\n\n".$this->signatureToPlainText($signature) : '');
        $htmlBody = '<div style="font-family: Arial, Helvetica, sans-serif; font-size: 14px; line-height: 1.5;">'
            .nl2br(e($normalizedBody), false)
            .($signature !== '' ? '<br><br>'.$signature : '')
            .'</div>';
        $boundary = '=_calebs_corner_'.bin2hex(random_bytes(12));

        $headers = [
            'From: '.$clean($account->email),
            'To: '.$clean($to),
            'Subject: '.$encodedSubject,
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="'.$boundary.'"',
        ];

        if ($inReplyTo) {
            $ref = $clean($inReplyTo);
            $headers[] = 'In-Reply-To: '.$ref;
            $headers[] = 'References: '.$ref;
        }

        $mime = implode("\r\n", $headers)."\r\n\r\n";
        $mime .= '--'.$boundary."\r\n";
        $mime .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $mime .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $mime .= chunk_split(base64_encode($plainBody), 76, "\r\n");
        $mime .= '--'.$boundary."\r\n";
        $mime .= "Content-Type: text/html; charset=UTF-8\r\n";
        $mime .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $mime .= chunk_split(base64_encode($htmlBody), 76, "\r\n");
        $mime .= '--'.$boundary."--\r\n";

        return $this->base64UrlEncode($mime);
    }

    private function signatureToPlainText(string $html): string
    {
        $withLinks = preg_replace_callback(
            '/<a\b[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/is',
            function (array $matches): string {
                $href = trim(html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                $label = trim(html_entity_decode(strip_tags($matches[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                if ($href === '') {
                    return $label;
                }
                if (str_starts_with(strtolower($href), 'mailto:')) {
                    $mail = substr($href, 7);

                    return $label !== '' && strcasecmp($label, $mail) !== 0 ? "{$label} ({$mail})" : $mail;
                }
                $normalizedHref = rtrim(preg_replace('#^https?://#i', '', $href) ?? $href, '/');
                $normalizedLabel = rtrim(preg_replace('#^https?://#i', '', $label) ?? $label, '/');
                if ($label === '' || strcasecmp($normalizedLabel, $normalizedHref) === 0) {
                    return $href;
                }

                return "{$label}: {$href}";
            },
            $html
        ) ?? $html;

        return $this->htmlToPlainText($withLinks);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function extractHtml(array $payload): string
    {
        $mimeType = (string) ($payload['mimeType'] ?? '');
        $data = data_get($payload, 'body.data');

        if ($mimeType === 'text/html' && is_string($data) && $data !== '') {
            return $this->base64UrlDecode($data);
        }

        $parts = $payload['parts'] ?? [];
        if (is_array($parts)) {
            foreach ($parts as $part) {
                if (($part['mimeType'] ?? '') === 'text/html' && is_string(data_get($part, 'body.data'))) {
                    return $this->base64UrlDecode((string) data_get($part, 'body.data'));
                }
            }
            foreach ($parts as $part) {
                $nested = $this->extractHtml((array) $part);
                if ($nested !== '') {
                    return $nested;
                }
            }
        }

        return '';
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function extractPlainText(array $payload): string
    {
        $mimeType = (string) ($payload['mimeType'] ?? '');
        $data = data_get($payload, 'body.data');

        if ($mimeType === 'text/plain' && is_string($data) && $data !== '') {
            return trim($this->base64UrlDecode($data));
        }

        $parts = $payload['parts'] ?? [];
        if (is_array($parts)) {
            foreach ($parts as $part) {
                if (($part['mimeType'] ?? '') === 'text/plain' && is_string(data_get($part, 'body.data'))) {
                    return trim($this->base64UrlDecode((string) data_get($part, 'body.data')));
                }
            }
            foreach ($parts as $part) {
                $nested = $this->extractPlainText((array) $part);
                if ($nested !== '') {
                    return $nested;
                }
            }
        }

        if ($mimeType === 'text/html' && is_string($data) && $data !== '') {
            return $this->htmlToPlainText($this->base64UrlDecode($data));
        }

        return is_string($data) && $data !== '' ? trim($this->base64UrlDecode($data)) : '';
    }

    private function htmlToPlainText(string $html): string
    {
        // Strip HTML comments (including Outlook <!--[if mso]>...<![endif]--> conditionals)
        $clean = preg_replace('/<!--.*?-->/s', ' ', $html) ?? $html;
        // Strip head, style, script, noscript, title blocks
        $clean = preg_replace('/<(head|style|script|noscript|title|svg)[^>]*>.*?<\/\1>/is', ' ', $clean) ?? $clean;
        // Preserve line breaks for common layout tags
        $clean = preg_replace('/<br\s*\/?>/i', "\n", $clean) ?? $clean;
        $clean = preg_replace('/<\/(p|div|tr|li|h[1-6]|section|table)>/i', "\n", $clean) ?? $clean;
        // Strip remaining tags and decode entities
        $clean = html_entity_decode(strip_tags($clean), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        // Normalize whitespace while keeping paragraph breaks
        $clean = preg_replace('/[ \t\x{00A0}]+/u', ' ', $clean) ?? $clean;
        $clean = preg_replace('/ *\n */', "\n", $clean) ?? $clean;
        $clean = preg_replace('/\n{3,}/', "\n\n", $clean) ?? $clean;

        return trim($clean);
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $value): string
    {
        $padded = strtr($value, '-_', '+/');
        $remainder = strlen($padded) % 4;
        if ($remainder > 0) {
            $padded .= str_repeat('=', 4 - $remainder);
        }

        return (string) base64_decode($padded, true);
    }
}

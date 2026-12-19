<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class WebPageFetcher
{
    private const MAX_BYTES = 524288; // 512 KB

    private const MAX_TEXT_CHARS = 12000;

    public function fetchText(string $url): string
    {
        $this->assertSafeUrl($url);

        $response = Http::timeout(15)
            ->withHeaders([
                'User-Agent' => 'CalebsCorner/1.0 (+personal productivity assistant)',
                'Accept' => 'text/html,application/xhtml+xml,text/plain;q=0.8',
            ])
            ->withOptions(['stream' => false, 'allow_redirects' => ['max' => 3]])
            ->get($url);

        $response->throw();

        $body = substr($response->body(), 0, self::MAX_BYTES);

        // Remove scripts, styles, and noscript blocks before stripping tags
        $cleaned = preg_replace('/<(script|style|noscript|svg)[^>]*>.*?<\/\1>/is', ' ', $body) ?? $body;
        $cleaned = html_entity_decode(strip_tags($cleaned), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $cleaned = preg_replace('/\s+/', ' ', $cleaned) ?? $cleaned;

        return substr(trim($cleaned), 0, self::MAX_TEXT_CHARS);
    }

    private function assertSafeUrl(string $url): void
    {
        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new \InvalidArgumentException('Only valid http:// and https:// URLs are supported.');
        }

        if (in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true)) {
            throw new \InvalidArgumentException('Local addresses are not allowed.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $isPublic = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
            if (! $isPublic) {
                throw new \InvalidArgumentException('Private or reserved IP addresses are not allowed.');
            }
        }
    }
}

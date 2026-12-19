<?php

namespace App\Services\Ai;

use App\Contracts\AiProviderInterface;
use Illuminate\Support\Facades\Http;

class CloudflareProvider implements AiProviderInterface
{
    public function name(): string
    {
        return 'cloudflare';
    }

    public function chat(array $messages, array $options = []): string
    {
        $config = config('ai.providers.cloudflare', []);
        if (! ($config['enabled'] ?? false)) {
            throw new \RuntimeException('cloudflare is disabled');
        }

        $token = (string) ($config['api_token'] ?? '');
        $accountId = (string) ($config['account_id'] ?? '');
        if ($token === '' || $accountId === '') {
            throw new \RuntimeException('cloudflare credentials are not configured');
        }

        $baseUrl = rtrim((string) ($config['base_url'] ?? 'https://api.cloudflare.com/client/v4'), '/');
        $model = (string) ($config['model'] ?? '@cf/meta/llama-3.3-70b-instruct-fp8-fast');

        $response = Http::timeout((int) config('ai.timeout_seconds', 30))
            ->withToken($token)
            ->post("{$baseUrl}/accounts/{$accountId}/ai/run/{$model}", [
                'messages' => array_values($messages),
            ]);

        $response->throw();

        return (string) data_get($response->json(), 'result.response', '');
    }
}

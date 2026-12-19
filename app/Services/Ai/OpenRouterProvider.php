<?php

namespace App\Services\Ai;

use App\Contracts\AiProviderInterface;
use Illuminate\Support\Facades\Http;

class OpenRouterProvider implements AiProviderInterface
{
    public function name(): string
    {
        return 'openrouter';
    }

    public function chat(array $messages, array $options = []): string
    {
        $config = config('ai.providers.openrouter', []);
        if (! ($config['enabled'] ?? false)) {
            throw new \RuntimeException('openrouter is disabled');
        }

        $apiKey = (string) ($config['api_key'] ?? '');
        if ($apiKey === '') {
            throw new \RuntimeException('openrouter api_key is not configured');
        }

        $payload = [
            'model' => (string) ($config['model'] ?? 'openrouter/free'),
            'messages' => array_values($messages),
        ];
        if ($options['json'] ?? false) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        $baseUrl = rtrim((string) ($config['base_url'] ?? 'https://openrouter.ai/api/v1'), '/');

        $response = Http::timeout((int) config('ai.timeout_seconds', 30))
            ->withToken($apiKey)
            ->withHeaders([
                'HTTP-Referer' => (string) config('app.url', 'http://localhost'),
                'X-Title' => (string) config('app.name', "Caleb's Corner"),
            ])
            ->post("{$baseUrl}/chat/completions", $payload);

        $response->throw();

        return (string) data_get($response->json(), 'choices.0.message.content', '');
    }
}

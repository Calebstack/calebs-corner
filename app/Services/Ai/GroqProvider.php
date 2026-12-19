<?php

namespace App\Services\Ai;

use App\Contracts\AiProviderInterface;
use Illuminate\Support\Facades\Http;

class GroqProvider implements AiProviderInterface
{
    public function name(): string
    {
        return 'groq';
    }

    public function chat(array $messages, array $options = []): string
    {
        $config = config('ai.providers.groq', []);
        if (! ($config['enabled'] ?? false)) {
            throw new \RuntimeException('groq is disabled');
        }

        $apiKey = (string) ($config['api_key'] ?? '');
        if ($apiKey === '') {
            throw new \RuntimeException('groq api_key is not configured');
        }

        $payload = [
            'model' => (string) ($config['model'] ?? 'llama-3.3-70b-versatile'),
            'messages' => array_values($messages),
        ];
        if ($options['json'] ?? false) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        $baseUrl = rtrim((string) ($config['base_url'] ?? 'https://api.groq.com/openai/v1'), '/');

        $response = Http::timeout((int) config('ai.timeout_seconds', 30))
            ->withToken($apiKey)
            ->post("{$baseUrl}/chat/completions", $payload);

        $response->throw();

        return (string) data_get($response->json(), 'choices.0.message.content', '');
    }
}

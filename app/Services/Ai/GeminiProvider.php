<?php

namespace App\Services\Ai;

use App\Contracts\AiProviderInterface;
use Illuminate\Support\Facades\Http;

class GeminiProvider implements AiProviderInterface
{
    public function name(): string
    {
        return 'gemini';
    }

    public function chat(array $messages, array $options = []): string
    {
        $config = config('ai.providers.gemini', []);
        if (! ($config['enabled'] ?? false)) {
            throw new \RuntimeException('gemini is disabled');
        }

        $apiKey = (string) ($config['api_key'] ?? '');
        if ($apiKey === '') {
            throw new \RuntimeException('gemini api_key is not configured');
        }

        $systemParts = [];
        $contents = [];
        foreach ($messages as $message) {
            $role = $message['role'] ?? 'user';
            $text = (string) ($message['content'] ?? '');
            if ($role === 'system') {
                $systemParts[] = ['text' => $text];
                continue;
            }

            $parts = [];
            if ($text !== '') {
                $parts[] = ['text' => $text];
            }
            foreach ($message['images'] ?? [] as $image) {
                if (! empty($image['data']) && ! empty($image['mime_type'])) {
                    $parts[] = [
                        'inlineData' => [
                            'mimeType' => (string) $image['mime_type'],
                            'data' => (string) $image['data'],
                        ],
                    ];
                }
            }

            $contents[] = [
                'role' => $role === 'assistant' ? 'model' : 'user',
                'parts' => $parts !== [] ? $parts : [['text' => '']],
            ];
        }

        $payload = ['contents' => $contents ?: [['role' => 'user', 'parts' => [['text' => '']]]]];
        if ($systemParts !== []) {
            $payload['systemInstruction'] = ['parts' => $systemParts];
        }
        if ($options['json'] ?? false) {
            $payload['generationConfig'] = ['responseMimeType' => 'application/json'];
        }

        $baseUrl = rtrim((string) ($config['base_url'] ?? 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $model = urlencode((string) ($config['model'] ?? 'gemini-3.5-flash-lite'));

        $response = Http::timeout((int) config('ai.timeout_seconds', 30))
            ->withHeaders(['x-goog-api-key' => $apiKey])
            ->post("{$baseUrl}/models/{$model}:generateContent", $payload);

        $response->throw();

        return (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
    }
}

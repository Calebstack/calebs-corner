<?php

namespace App\Services;

use App\Models\AiProviderState;
use Illuminate\Support\Facades\Http;

class AiRouter
{
    public function chat(array $messages, array $options = []): array
    {
        foreach (config('ai.order') as $provider) {
            $state = AiProviderState::find($provider);
            if ($state?->cooldown_until?->isFuture()) continue;
            try {
                $text = $this->callProvider($provider, $messages, $options);
                if ($text !== '') {
                    $state ??= new AiProviderState(['provider' => $provider]);
                    $state->fill(['provider' => $provider, 'cooldown_until' => null, 'last_error' => null, 'last_used_at' => now()]);
                    $state->save();
                    return ['provider' => $provider, 'text' => $text];
                }
            } catch (\Throwable $error) {
                AiProviderState::updateOrCreate(['provider' => $provider], [
                    'cooldown_until' => now()->addMinutes(60),
                    'last_error' => substr($error->getMessage(), 0, 1000),
                ]);
            }
        }
        return ['provider' => null, 'text' => '', 'error' => 'All configured AI providers are unavailable. Please try again later.'];
    }

    public function extractJson(array $messages): array
    {
        $attempt = $this->chat($messages, ['json' => true]);
        $decoded = json_decode($attempt['text'], true);
        if (json_last_error() !== JSON_ERROR_NONE) $attempt = $this->chat(array_merge($messages, [['role' => 'user', 'content' => 'Return only valid JSON matching the request.']]), ['json' => true]);
        $decoded = json_decode($attempt['text'] ?? '', true);
        return ['result' => is_array($decoded) ? $decoded : null, 'provider' => $attempt['provider'], 'error' => $attempt['error'] ?? null];
    }

    private function callProvider(string $provider, array $messages, array $options): string
    {
        $settings = config("ai.providers.$provider");
        if (!$settings || !($settings['enabled'] ?? false)) throw new \RuntimeException("$provider is disabled");
        $prompt = collect($messages)->map(fn ($m) => ($m['role'] ?? 'user').': '.($m['content'] ?? ''))->implode("\n");

        if ($provider === 'gemini') {
            $response = Http::timeout(30)->post('https://generativelanguage.googleapis.com/v1beta/models/'.urlencode($settings['model']).':generateContent?key='.urlencode((string) env('GEMINI_API_KEY')), [
                'contents' => [['parts' => [['text' => $prompt]]]],
            ]);
            $response->throw();
            return data_get($response->json(), 'candidates.0.content.parts.0.text', '');
        }
        if ($provider === 'cloudflare') {
            $account = env('CLOUDFLARE_ACCOUNT_ID');
            $response = Http::timeout(30)->withToken((string) env('CLOUDFLARE_API_TOKEN'))->post("https://api.cloudflare.com/client/v4/accounts/$account/ai/run/".$settings['model'], [
                'messages' => $messages,
            ]);
            $response->throw();
            return data_get($response->json(), 'result.response', '');
        }

        $base = $provider === 'groq' ? 'https://api.groq.com/openai/v1' : 'https://openrouter.ai/api/v1';
        $key = $provider === 'groq' ? env('GROQ_API_KEY') : env('OPENROUTER_API_KEY');
        $response = Http::timeout(30)->withToken((string) $key)->post("$base/chat/completions", [
            'model' => $settings['model'],
            'messages' => $messages,
            'response_format' => ($options['json'] ?? false) ? ['type' => 'json_object'] : null,
        ]);
        $response->throw();
        return data_get($response->json(), 'choices.0.message.content', '');
    }
}

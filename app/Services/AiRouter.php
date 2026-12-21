<?php

namespace App\Services;

use App\Contracts\AiProviderInterface;
use App\Models\AiProviderState;
use App\Services\Ai\CloudflareProvider;
use App\Services\Ai\GeminiProvider;
use App\Services\Ai\GroqProvider;
use App\Services\Ai\OpenRouterProvider;
use Carbon\Carbon;
use Illuminate\Http\Client\RequestException;

class AiRouter
{
    /** @var array<string, AiProviderInterface> */
    private array $providers;

    public function __construct()
    {
        $this->providers = [
            'gemini' => new GeminiProvider,
            'groq' => new GroqProvider,
            'openrouter' => new OpenRouterProvider,
            'cloudflare' => new CloudflareProvider,
        ];
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     * @param  array<string, mixed>  $options
     * @return array{provider: ?string, text: string, error?: string}
     */
    public function chat(array $messages, array $options = []): array
    {
        $hasImages = (bool) ($options['requires_vision'] ?? false);
        if (! $hasImages) {
            foreach ($messages as $msg) {
                if (! empty($msg['images'])) {
                    $hasImages = true;
                    break;
                }
            }
        }

        $order = config('ai.order', []);
        if ($hasImages) {
            // Route image/multimodal requests to vision-capable providers first
            $visionProviders = array_values(array_intersect(['gemini', 'openrouter'], $order));
            foreach (['gemini', 'openrouter'] as $vp) {
                if (! in_array($vp, $visionProviders, true)) {
                    $visionProviders[] = $vp;
                }
            }
            $order = $visionProviders;
        }

        foreach ($order as $providerName) {
            $provider = $this->providers[$providerName] ?? null;
            if (! $provider) {
                continue;
            }

            if (! (config("ai.providers.{$providerName}.enabled") ?? false)) {
                continue;
            }

            $state = AiProviderState::find($providerName);
            if ($state?->cooldown_until?->isFuture()) {
                continue;
            }

            try {
                $text = trim($provider->chat($messages, $options));
                if ($text !== '') {
                    AiProviderState::updateOrCreate(
                        ['provider' => $providerName],
                        [
                            'cooldown_until' => null,
                            'last_error' => null,
                            'last_used_at' => now(),
                        ]
                    );

                    return ['provider' => $providerName, 'text' => $text];
                }

                throw new \RuntimeException("{$providerName} returned an empty response");
            } catch (\Throwable $error) {
                $cooldownUntil = $this->shouldCooldown($error)
                    ? $this->calculateCooldown($error)
                    : now()->addMinutes(5);

                AiProviderState::updateOrCreate(
                    ['provider' => $providerName],
                    [
                        'cooldown_until' => $cooldownUntil,
                        'last_error' => substr($error->getMessage(), 0, 1000),
                    ]
                );
            }
        }

        return [
            'provider' => null,
            'text' => '',
            'error' => 'All configured AI providers are unavailable right now. Please try again later.',
        ];
    }

    /**
     * Call the router expecting a JSON object/array, stripping markdown fences and retrying once if invalid.
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     * @return array{result: ?array<string, mixed>, provider: ?string, error: ?string}
     */
    public function extractJson(array $messages): array
    {
        $attempt = $this->chat($messages, ['json' => true]);
        $decoded = $this->decodeJson($attempt['text'] ?? '');

        if ($decoded === null && ($attempt['provider'] !== null || ($attempt['text'] ?? '') !== '')) {
            $retryMessages = array_merge($messages, [
                ['role' => 'user', 'content' => 'Your previous reply was not valid JSON. Return ONLY a valid raw JSON object with no markdown fences or commentary.'],
            ]);
            $attempt = $this->chat($retryMessages, ['json' => true]);
            $decoded = $this->decodeJson($attempt['text'] ?? '');
        }

        return [
            'result' => $decoded,
            'provider' => $attempt['provider'],
            'error' => $attempt['error'] ?? ($decoded === null ? 'Could not parse valid JSON from the AI response.' : null),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeJson(string $text): ?array
    {
        $trimmed = trim($text);
        if ($trimmed === '') {
            return null;
        }

        // Strip ```json ... ``` or ``` ... ``` fences if present
        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $trimmed, $matches)) {
            $trimmed = trim($matches[1]);
        }

        $decoded = json_decode($trimmed, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        // Try extracting the outermost JSON object if wrapped in brief text
        if (preg_match('/\{.*\}/s', $trimmed, $matches)) {
            $decoded = json_decode($matches[0], true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    private function shouldCooldown(\Throwable $error): bool
    {
        if ($error instanceof RequestException && $error->response) {
            $status = $error->response->status();
            if (in_array($status, [402, 429], true) || $status >= 500) {
                return true;
            }
        }

        $msg = strtolower($error->getMessage());

        return str_contains($msg, 'rate')
            || str_contains($msg, 'quota')
            || str_contains($msg, 'billing')
            || str_contains($msg, '429')
            || str_contains($msg, '402')
            || str_contains($msg, 'timed out')
            || str_contains($msg, 'timeout');
    }

    private function calculateCooldown(\Throwable $error): Carbon
    {
        $defaultMinutes = max(1, (int) config('ai.cooldown_minutes', 60));
        $dailyMinutes = max($defaultMinutes, (int) config('ai.daily_cooldown_minutes', 1440));

        if ($error instanceof RequestException && $error->response) {
            $retryAfter = $error->response->header('Retry-After');
            if ($retryAfter !== '') {
                if (is_numeric($retryAfter)) {
                    $seconds = max(60, (int) $retryAfter);

                    return now()->addSeconds($seconds);
                }

                try {
                    $parsed = Carbon::parse($retryAfter);
                    if ($parsed->isFuture()) {
                        return $parsed;
                    }
                } catch (\Throwable) {
                    // Fall through to default rules
                }
            }
        }

        $msg = strtolower($error->getMessage());
        if (str_contains($msg, 'per day') || str_contains($msg, 'daily') || str_contains($msg, 'rpd')) {
            return now()->addMinutes($dailyMinutes);
        }

        return now()->addMinutes($defaultMinutes);
    }
}

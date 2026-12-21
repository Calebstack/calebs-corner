<?php

return [
    'providers' => [
        'gemini' => [
            'enabled' => (bool) env('GEMINI_ENABLED', true),
            'api_key' => env('GEMINI_API_KEY'),
            'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
            'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        ],
        'groq' => [
            'enabled' => (bool) env('GROQ_ENABLED', true),
            'api_key' => env('GROQ_API_KEY'),
            'model' => env('GROQ_MODEL', 'openai/gpt-oss-120b'),
            'whisper_model' => env('GROQ_WHISPER_MODEL', 'whisper-large-v3-turbo'),
            'base_url' => env('GROQ_BASE_URL', 'https://api.groq.com/openai/v1'),
        ],
        'openrouter' => [
            'enabled' => (bool) env('OPENROUTER_ENABLED', true),
            'api_key' => env('OPENROUTER_API_KEY'),
            'model' => env('OPENROUTER_MODEL', 'openrouter/free'),
            'base_url' => env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1'),
        ],
        'cloudflare' => [
            'enabled' => (bool) env('CLOUDFLARE_ENABLED', true),
            'api_token' => env('CLOUDFLARE_API_TOKEN'),
            'account_id' => env('CLOUDFLARE_ACCOUNT_ID'),
            'model' => env('CLOUDFLARE_MODEL', '@cf/meta/llama-3.3-70b-instruct-fp8-fast'),
            'base_url' => env('CLOUDFLARE_BASE_URL', 'https://api.cloudflare.com/client/v4'),
        ],
    ],
    'order' => array_values(array_filter(array_map('trim', explode(',', env('AI_PROVIDER_ORDER', 'groq,gemini,openrouter,cloudflare'))))),
    'cooldown_minutes' => (int) env('AI_COOLDOWN_MINUTES', 60),
    'daily_cooldown_minutes' => (int) env('AI_DAILY_COOLDOWN_MINUTES', 1440),
    'timeout_seconds' => (int) env('AI_TIMEOUT_SECONDS', 12),
];

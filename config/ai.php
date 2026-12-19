<?php

return [
    'providers' => [
        'gemini' => ['enabled' => env('GEMINI_ENABLED', true), 'model' => env('GEMINI_MODEL', 'gemini-2.0-flash')],
        'groq' => ['enabled' => env('GROQ_ENABLED', true), 'model' => env('GROQ_MODEL', 'llama-3.3-70b-versatile')],
        'openrouter' => ['enabled' => env('OPENROUTER_ENABLED', true), 'model' => env('OPENROUTER_MODEL', 'openrouter/free')],
        'cloudflare' => ['enabled' => env('CLOUDFLARE_ENABLED', true), 'model' => env('CLOUDFLARE_MODEL', '@cf/meta/llama-3.3-70b-instruct-fp8-fast')],
    ],
    'order' => array_values(array_filter(array_map('trim', explode(',', env('AI_PROVIDER_ORDER', 'gemini,groq,openrouter,cloudflare'))))),
];

<?php

$key = env('APP_KEY');

return [
    'name' => env('APP_NAME', 'KoraCart'),
    'env' => env('APP_ENV', 'production'),
    'debug' => (bool) env('APP_DEBUG', false),
    'url' => env('APP_URL', 'http://localhost'),
    'release_commit' => env('RENDER_GIT_COMMIT', env('GITHUB_SHA', 'unknown')),
    'timezone' => env('APP_TIMEZONE', 'Africa/Lagos'),
    'locale' => env('APP_LOCALE', 'en'),
    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),
    'faker_locale' => env('APP_FAKER_LOCALE', 'en_NG'),
    'cipher' => 'AES-256-CBC',
    // Render generates a 256-bit base64 key without Laravel's prefix.
    'key' => $key && !str_starts_with($key, 'base64:') ? 'base64:'.$key : $key,
    'previous_keys' => array_filter(explode(',', env('APP_PREVIOUS_KEYS', ''))),
    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],
];

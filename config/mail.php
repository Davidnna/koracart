<?php

return [
    'default' => env('MAIL_MAILER', 'array'),
    'delivery_enabled' => (bool) env('MAIL_DELIVERY_ENABLED', false),
    'mailers' => [
        'smtp' => ['transport' => 'smtp', 'scheme' => env('MAIL_SCHEME'), 'url' => env('MAIL_URL'), 'host' => env('MAIL_HOST', '127.0.0.1'), 'port' => env('MAIL_PORT', 2525), 'username' => env('MAIL_USERNAME'), 'password' => env('MAIL_PASSWORD'), 'timeout' => null, 'local_domain' => env('MAIL_EHLO_DOMAIN')],
        'log' => ['transport' => 'log', 'channel' => env('MAIL_LOG_CHANNEL')],
        'array' => ['transport' => 'array'],
        'resend' => ['transport' => 'resend'],
        'google_apps_script' => [
            'transport' => 'google_apps_script',
            'endpoint' => env('GOOGLE_APPS_SCRIPT_URL'),
            'secret' => env('GOOGLE_APPS_SCRIPT_SECRET'),
            'from_name' => env('MAIL_FROM_NAME', 'KoraCart'),
        ],
    ],
    'from' => ['address' => env('MAIL_FROM_ADDRESS', 'no-reply@koracart.local'), 'name' => env('MAIL_FROM_NAME', 'KoraCart')],
];

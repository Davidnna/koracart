<?php

return [
    'imagekit' => [
        'private_key' => env('IMAGEKIT_PRIVATE_KEY'),
    ],
    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],
    'paystack' => [
        'public_key' => env('PAYSTACK_PUBLIC_KEY'),
        'secret_key' => env('PAYSTACK_SECRET_KEY'),
        'payment_url' => env('PAYSTACK_PAYMENT_URL', 'https://api.paystack.co'),
        'webhook_secret' => env('PAYSTACK_WEBHOOK_SECRET'),
        'webhook_secrets' => array_values(array_filter(array_map('trim', explode(',', (string) env('PAYSTACK_WEBHOOK_SECRETS', env('PAYSTACK_WEBHOOK_SECRET', '')))))),
        'currency' => env('PAYSTACK_CURRENCY', 'NGN'),
    ],
];

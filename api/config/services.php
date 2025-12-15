<?php

return [
    'sbp' => [
        'api_key' => env('SBP_API_KEY'),
        'api_secret' => env('SBP_API_SECRET'),
        'merchant_id' => env('SBP_MERCHANT_ID'),
        'webhook_secret' => env('SBP_WEBHOOK_SECRET'),
    ],

    'mail' => [
        'driver' => env('MAIL_DRIVER', 'log'),
        'host' => env('MAIL_HOST', 'mailpit'),
        'port' => env('MAIL_PORT', 1025),
        'username' => env('MAIL_USERNAME'),
        'password' => env('MAIL_PASSWORD'),
        'encryption' => env('MAIL_ENCRYPTION'),
        'from' => [
            'address' => env('MAIL_FROM_ADDRESS', 'noreply@booking.local'),
            'name' => env('MAIL_FROM_NAME', 'Booking API'),
        ],
    ],
];

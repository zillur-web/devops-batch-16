<?php

return [
    'default_gateway' => env('PAYMENT_GATEWAY', 'manual'),
    'currency' => env('PAYMENT_CURRENCY', 'BDT'),

    'gateways' => [
        'manual' => [
            'driver' => 'manual',
            'enabled' => true,
            // Shared secret for webhook simulation / future gateways
            'webhook_secret' => env('PAYMENT_MANUAL_WEBHOOK_SECRET', 'studyaid-manual-secret'),
        ],
        'sslcommerz' => [
            'driver' => 'sslcommerz',
            'enabled' => (bool) env('SSLCOMMERZ_ENABLED', false),
            'store_id' => env('SSLCOMMERZ_STORE_ID'),
            'store_password' => env('SSLCOMMERZ_STORE_PASSWORD'),
            'sandbox' => (bool) env('SSLCOMMERZ_SANDBOX', true),
            'webhook_secret' => env('SSLCOMMERZ_WEBHOOK_SECRET'),
        ],
        'bkash' => [
            'driver' => 'bkash',
            'enabled' => (bool) env('BKASH_ENABLED', false),
            'app_key' => env('BKASH_APP_KEY'),
            'app_secret' => env('BKASH_APP_SECRET'),
            'username' => env('BKASH_USERNAME'),
            'password' => env('BKASH_PASSWORD'),
            'sandbox' => (bool) env('BKASH_SANDBOX', true),
            'webhook_secret' => env('BKASH_WEBHOOK_SECRET'),
        ],
        'nagad' => [
            'driver' => 'nagad',
            'enabled' => (bool) env('NAGAD_ENABLED', false),
            'merchant_id' => env('NAGAD_MERCHANT_ID'),
            'sandbox' => (bool) env('NAGAD_SANDBOX', true),
            'webhook_secret' => env('NAGAD_WEBHOOK_SECRET'),
        ],
    ],
];

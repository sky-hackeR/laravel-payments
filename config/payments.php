<?php

return [

    'default' => env('PAYMENT_GATEWAY', 'paystack'),

    'currency' => env('PAYMENT_CURRENCY', 'NGN'),

    'gateways' => [

        'paystack' => [
            'secret_key' => env('PAYSTACK_SECRET_KEY'),
            'public_key' => env('PAYSTACK_PUBLIC_KEY'),
            'base_url' => env('PAYSTACK_BASE_URL', 'https://api.paystack.co'),
            'webhook_secret' => env('PAYSTACK_WEBHOOK_SECRET'),
        ],

        'flutterwave' => [
            'secret_key' => env('FLUTTERWAVE_SECRET_KEY'),
            'public_key' => env('FLUTTERWAVE_PUBLIC_KEY'),
            'base_url' => env('FLUTTERWAVE_BASE_URL'),
            'webhook_secret' => env('FLUTTERWAVE_WEBHOOK_SECRET'),
        ],

        'stripe' => [
            'secret_key' => env('STRIPE_SECRET_KEY'),
            'public_key' => env('STRIPE_PUBLIC_KEY'),
            'base_url' => env('STRIPE_BASE_URL', 'https://api.stripe.com'),
            'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        ],

        'monnify' => [
            'api_key' => env('MONNIFY_API_KEY'),
            'secret_key' => env('MONNIFY_SECRET_KEY'),
            'contract_code' => env('MONNIFY_CONTRACT_CODE'),
            'base_url' => env('MONNIFY_BASE_URL'),
        ],

        'interswitch' => [
            'client_id' => env('INTERSWITCH_CLIENT_ID'),
            'client_secret' => env('INTERSWITCH_CLIENT_SECRET'),
            'base_url' => env('INTERSWITCH_BASE_URL'),
        ],

    ],

    'http' => [
        'connect_timeout' => (int) env('PAYMENT_CONNECT_TIMEOUT', 5),
        'timeout' => (int) env('PAYMENT_TIMEOUT', 30),
    ],

    'webhooks' => [
        'enabled' => (bool) env('PAYMENT_WEBHOOKS_ENABLED', true),
        'prefix' => env('PAYMENT_WEBHOOKS_PREFIX', 'payments/webhooks'),
        'middleware' => [],
    ],

];
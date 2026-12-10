<?php

return [

    'default' => env('PAYMENT_GATEWAY'),

    'currency' => env('PAYMENT_CURRENCY', 'NGN'),

    'gateways' => [

        'paystack' => [
            'enabled' => (bool) env('PAYMENT_PAYSTACK_ENABLED', false),
            'secret_key' => env('PAYSTACK_SECRET_KEY'),
            'public_key' => env('PAYSTACK_PUBLIC_KEY'),
            'base_url' => env('PAYSTACK_BASE_URL', 'https://api.paystack.co'),
            'webhook_secret' => env('PAYSTACK_WEBHOOK_SECRET'),
        ],

        'flutterwave' => [
            'enabled' => (bool) env('PAYMENT_FLUTTERWAVE_ENABLED', false),
            'secret_key' => env('FLUTTERWAVE_SECRET_KEY'),
            'public_key' => env('FLUTTERWAVE_PUBLIC_KEY'),
            'base_url' => env('FLUTTERWAVE_BASE_URL', 'https://api.flutterwave.com/v3'),
            'webhook_secret' => env('FLUTTERWAVE_WEBHOOK_SECRET'),
        ],

        'stripe' => [
            'enabled' => (bool) env('PAYMENT_STRIPE_ENABLED', false),
            'secret_key' => env('STRIPE_SECRET_KEY'),
            'public_key' => env('STRIPE_PUBLIC_KEY'),
            'base_url' => env('STRIPE_BASE_URL', 'https://api.stripe.com'),
            'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        ],

        'monnify' => [
            'enabled' => (bool) env('PAYMENT_MONNIFY_ENABLED', false),
            'api_key' => env('MONNIFY_API_KEY'),
            'secret_key' => env('MONNIFY_SECRET_KEY'),
            'contract_code' => env('MONNIFY_CONTRACT_CODE'),
            'base_url' => env('MONNIFY_BASE_URL', 'https://sandbox.monnify.com'),
        ],

        'interswitch' => [
            'enabled' => (bool) env('PAYMENT_INTERSWITCH_ENABLED', false),
            'merchant_code' => env('INTERSWITCH_MERCHANT_CODE'),
            'pay_item_id' => env('INTERSWITCH_PAY_ITEM_ID'),
            'base_url' => env('INTERSWITCH_BASE_URL', 'https://sandbox.interswitchng.com'),
        ],

    ],

    'http' => [
        'connect_timeout' => (int) env('PAYMENT_CONNECT_TIMEOUT', 5),
        'timeout' => (int) env('PAYMENT_TIMEOUT', 30),
    ],

    'webhooks' => [
        'enabled' => (bool) env('PAYMENT_WEBHOOKS_ENABLED', false),
        'prefix' => env('PAYMENT_WEBHOOKS_PREFIX', 'payments/webhooks'),
        'middleware' => [],
    ],

];
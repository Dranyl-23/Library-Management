<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Online Payment Gateway Driver
    |--------------------------------------------------------------------------
    |
    | Provider-agnostic payment gateway configuration. Defaults to the signed
    | webhook `sandbox` driver for local development and automated testing.
    | Production drivers (e.g. PayMongo, Stripe) can be registered in
    | PaymentGatewayManager without modifying fine/payment workflows.
    |
    */

    'default' => env('PAYMENT_GATEWAY', 'sandbox'),

    'drivers' => [
        'sandbox' => [
            'webhook_secret' => env('PAYMENT_SANDBOX_WEBHOOK_SECRET', 'libracore-sandbox-webhook-secret-change-in-production'),
            'allow_simulator' => (bool) env('PAYMENT_SANDBOX_SIMULATOR', true),
        ],
    ],
];

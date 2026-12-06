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

    'webhook_tolerance_seconds' => max(30, (int) env('PAYMENT_WEBHOOK_TOLERANCE_SECONDS', 300)),

    'drivers' => [
        'sandbox' => [
            'webhook_secret' => (string) env('PAYMENT_SANDBOX_WEBHOOK_SECRET', ''),
            'allow_simulator' => filter_var(env('PAYMENT_SANDBOX_SIMULATOR', false), FILTER_VALIDATE_BOOL),
        ],
    ],
];

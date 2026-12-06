<?php

namespace App\Services\Payments;

use App\Models\PaymentIntent;

interface PaymentGatewayInterface
{
    public function driver(): string;

    /**
     * Create an external checkout session for a payment intent.
     *
     * @return array{checkout_url: string, metadata: array<string, mixed>}
     */
    public function createCheckoutSession(PaymentIntent $intent): array;

    /**
     * Verify raw webhook payload authenticity using HMAC / provider signature.
     */
    public function verifyWebhookSignature(string $rawPayload, string $signature): bool;

    /**
     * Parse a verified webhook payload into normalized fields.
     *
     * @param  array<string, mixed>  $payload
     * @return array{event: string, external_reference: string, provider_reference: string, status: string}
     */
    public function parseWebhookPayload(array $payload): array;
}

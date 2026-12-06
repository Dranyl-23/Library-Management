<?php

namespace App\Services\Payments;

use App\Models\PaymentIntent;

class SandboxPaymentGateway implements PaymentGatewayInterface
{
    public function driver(): string
    {
        return 'sandbox';
    }

    /**
     * @return array{checkout_url: string, metadata: array<string, mixed>}
     */
    public function createCheckoutSession(PaymentIntent $intent): array
    {
        $frontendUrl = rtrim((string) config('app.frontend_url', 'http://localhost:5173'), '/');

        return [
            'checkout_url' => $frontendUrl.'/member/fines?'.http_build_query([
                'sandbox_intent' => $intent->id,
                'ref' => $intent->external_reference,
            ]),
            'metadata' => [
                'mode' => 'sandbox',
                'simulator_enabled' => app()->environment(['local', 'testing'])
                    && (bool) config('payments.drivers.sandbox.allow_simulator', false),
            ],
        ];
    }

    public function verifyWebhookSignature(string $rawPayload, string $signature, ?string $timestamp = null): bool
    {
        $secret = (string) config('payments.drivers.sandbox.webhook_secret', '');

        if ($secret === '' || $signature === '') {
            return false;
        }

        if ($timestamp !== null && $timestamp !== '') {
            if (! ctype_digit($timestamp)) {
                return false;
            }

            $tolerance = (int) config('payments.webhook_tolerance_seconds', 300);
            if (abs(now()->timestamp - (int) $timestamp) > $tolerance) {
                return false;
            }

            $expected = hash_hmac('sha256', $timestamp.'.'.$rawPayload, $secret);

            return hash_equals($expected, $signature);
        }

        $expected = hash_hmac('sha256', $rawPayload, $secret);

        return hash_equals($expected, $signature);
    }

    public function signPayload(string $rawPayload, ?string $timestamp = null): string
    {
        $secret = (string) config('payments.drivers.sandbox.webhook_secret', '');

        if ($timestamp !== null && $timestamp !== '') {
            return hash_hmac('sha256', $timestamp.'.'.$rawPayload, $secret);
        }

        return hash_hmac('sha256', $rawPayload, $secret);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{event: string, external_reference: string, provider_reference: string, status: string, amount: ?string}
     */
    public function parseWebhookPayload(array $payload): array
    {
        return [
            'event' => (string) ($payload['event'] ?? ''),
            'external_reference' => (string) ($payload['external_reference'] ?? ''),
            'provider_reference' => (string) ($payload['provider_reference'] ?? ''),
            'status' => (string) ($payload['status'] ?? ''),
            'amount' => isset($payload['amount']) && is_numeric($payload['amount'])
                ? number_format((float) $payload['amount'], 2, '.', '')
                : null,
        ];
    }
}

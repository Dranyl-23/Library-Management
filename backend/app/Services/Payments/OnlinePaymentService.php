<?php

namespace App\Services\Payments;

use App\Enums\FineStatus;
use App\Enums\PaymentIntentStatus;
use App\Enums\PaymentMethod;
use App\Exceptions\DomainException;
use App\Models\Fine;
use App\Models\PaymentIntent;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\FinePaymentService;
use App\Services\PolicyService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OnlinePaymentService
{
    public function __construct(
        public PaymentGatewayManager $gatewayManager,
        public FinePaymentService $finePaymentService,
        public PolicyService $policyService,
        public AuditLogService $auditLogService,
    ) {}

    public function initiateCheckout(Fine $fine, User $actor, ?string $idempotencyKey = null, ?string $driver = null): PaymentIntent
    {
        return DB::transaction(function () use ($fine, $actor, $idempotencyKey, $driver): PaymentIntent {
            $lockedFine = Fine::with(['payments', 'member.user'])->whereKey($fine->id)->lockForUpdate()->firstOrFail();

            if (in_array($lockedFine->status, [FineStatus::Paid, FineStatus::Waived], true)) {
                throw new DomainException(
                    message: 'This fine has already been fully settled or waived.',
                    errorCode: 'FINE_ALREADY_SETTLED',
                    statusCode: 409,
                );
            }

            if ($idempotencyKey) {
                $existing = PaymentIntent::query()
                    ->where('idempotency_key', $idempotencyKey)
                    ->where('fine_id', $lockedFine->id)
                    ->first();

                if ($existing) {
                    return $existing->load(['fine.payments', 'payment']);
                }
            }

            // Always calculate remaining balance strictly on the server
            $remainingBalance = $lockedFine->remainingBalance();
            if ((int) round(((float) $remainingBalance) * 100) <= 0) {
                throw new DomainException(
                    message: 'Remaining balance on this fine is zero.',
                    errorCode: 'FINE_ALREADY_SETTLED',
                    statusCode: 409,
                );
            }

            $gateway = $this->gatewayManager->driver($driver);

            // Prevent concurrent duplicate Pending intents for the same fine/driver/balance
            $existingPending = PaymentIntent::query()
                ->where('fine_id', $lockedFine->id)
                ->where('driver', $gateway->driver())
                ->where('status', PaymentIntentStatus::Pending)
                ->where('amount', $remainingBalance)
                ->latest('id')
                ->first();

            if ($existingPending) {
                return $existingPending->load(['fine.payments', 'payment']);
            }

            $externalRef = 'PI-'.now()->format('Ymd').'-'.strtoupper(Str::random(10));
            $resolvedIdempotencyKey = $idempotencyKey ?: 'idem-'.$lockedFine->id.'-'.Str::uuid()->toString();

            $intent = PaymentIntent::create([
                'fine_id' => $lockedFine->id,
                'member_id' => $lockedFine->member_id,
                'initiated_by' => $actor->id,
                'driver' => $gateway->driver(),
                'external_reference' => $externalRef,
                'idempotency_key' => $resolvedIdempotencyKey,
                'amount' => $remainingBalance,
                'currency' => (string) $this->policyService->get('currency_code', 'PHP'),
                'status' => PaymentIntentStatus::Pending,
            ]);

            $session = $gateway->createCheckoutSession($intent);
            $intent->update([
                'checkout_url' => $session['checkout_url'],
                'metadata' => $session['metadata'],
            ]);

            $this->auditLogService->record(
                actor: $actor,
                action: 'payment_intent.created',
                subjectType: PaymentIntent::class,
                subjectId: $intent->id,
                after: $intent->toArray(),
            );

            return $intent->load(['fine.payments', 'payment']);
        });
    }

    public function handleWebhook(string $driverName, string $rawPayload, string $signature, ?string $timestamp = null): PaymentIntent
    {
        $gateway = $this->gatewayManager->driver($driverName);

        if (! $gateway->verifyWebhookSignature($rawPayload, $signature, $timestamp)) {
            throw new DomainException(
                message: 'Invalid payment webhook signature.',
                errorCode: 'INVALID_WEBHOOK_SIGNATURE',
                statusCode: 401,
            );
        }

        /** @var array<string, mixed>|null $decoded */
        $decoded = json_decode($rawPayload, true);
        if (! is_array($decoded)) {
            throw new DomainException(
                message: 'Malformed webhook payload.',
                errorCode: 'INVALID_WEBHOOK_PAYLOAD',
                statusCode: 422,
            );
        }

        $parsed = $gateway->parseWebhookPayload($decoded);
        if ($parsed['external_reference'] === '') {
            throw new DomainException(
                message: 'Webhook payload missing external_reference.',
                errorCode: 'INVALID_WEBHOOK_PAYLOAD',
                statusCode: 422,
            );
        }

        return DB::transaction(function () use ($driverName, $parsed): PaymentIntent {
            $intentLookup = PaymentIntent::query()
                ->select(['id', 'fine_id'])
                ->where('driver', $driverName)
                ->where('external_reference', $parsed['external_reference'])
                ->first();

            if (! $intentLookup) {
                throw new DomainException(
                    message: 'Payment intent not found for webhook reference.',
                    errorCode: 'PAYMENT_INTENT_NOT_FOUND',
                    statusCode: 404,
                );
            }

            // Acquire Fine lock before PaymentIntent lock to match initiateCheckout() lock order and avoid deadlocks
            Fine::query()->whereKey($intentLookup->fine_id)->lockForUpdate()->first();

            $intent = PaymentIntent::query()
                ->with(['fine.member.user', 'initiatedByUser'])
                ->whereKey($intentLookup->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Idempotency: already finalized intents are returned cleanly without duplicate charges
            if ($intent->status === PaymentIntentStatus::Completed) {
                return $intent->load(['fine.payments', 'payment']);
            }

            // Terminal failed/expired intents cannot transition to completed
            if (in_array($intent->status, [PaymentIntentStatus::Failed, PaymentIntentStatus::Expired], true)) {
                throw new DomainException(
                    message: 'This payment intent is already closed and cannot be updated.',
                    errorCode: 'PAYMENT_INTENT_TERMINAL',
                    statusCode: 409,
                );
            }

            $isSucceeded = $parsed['event'] === 'payment.succeeded' && $parsed['status'] === 'succeeded';
            $isIntermediatePending = in_array($parsed['status'], ['pending', 'processing'], true)
                && $parsed['event'] !== 'payment.failed';

            if ($isIntermediatePending) {
                $intent->update([
                    'metadata' => array_merge($intent->metadata ?? [], ['webhook_event' => $parsed]),
                ]);

                return $intent->load(['fine.payments', 'payment']);
            }

            if (! $isSucceeded) {
                $intent->update([
                    'status' => PaymentIntentStatus::Failed,
                    'metadata' => array_merge($intent->metadata ?? [], ['webhook_event' => $parsed]),
                ]);

                return $intent->load(['fine.payments', 'payment']);
            }

            // When the gateway supplies a settled amount, ensure it matches the server-locked intent amount
            if ($parsed['amount'] !== null) {
                $webhookCents = (int) round(((float) $parsed['amount']) * 100);
                $intentCents = (int) round(((float) $intent->amount) * 100);
                if ($webhookCents !== $intentCents) {
                    throw new DomainException(
                        message: 'Webhook payment amount does not match expected payment intent amount.',
                        errorCode: 'WEBHOOK_AMOUNT_MISMATCH',
                        statusCode: 422,
                    );
                }
            }

            $actor = $intent->initiatedByUser ?? $intent->fine->member->user;
            $providerRef = $parsed['provider_reference'] !== ''
                ? $parsed['provider_reference']
                : 'ONL-'.$intent->external_reference;

            $payment = $this->finePaymentService->recordPayment(
                fine: $intent->fine,
                staff: $actor,
                amount: (string) $intent->amount,
                method: PaymentMethod::Online,
                referenceNumber: $providerRef,
            );

            $intent->update([
                'status' => PaymentIntentStatus::Completed,
                'payment_id' => $payment->id,
                'completed_at' => now(),
                'metadata' => array_merge($intent->metadata ?? [], [
                    'webhook_event' => $parsed,
                ]),
            ]);

            $this->auditLogService->record(
                actor: $actor,
                action: 'payment_intent.completed',
                subjectType: PaymentIntent::class,
                subjectId: $intent->id,
                after: $intent->fresh()?->toArray(),
            );

            return $intent->load(['fine.payments', 'payment']);
        });
    }

    public function simulateSandboxCompletion(PaymentIntent $intent): PaymentIntent
    {
        if (
            $intent->driver !== 'sandbox'
            || ! app()->environment(['local', 'testing'])
            || ! (bool) config('payments.drivers.sandbox.allow_simulator', false)
        ) {
            throw new DomainException(
                message: 'Sandbox payment simulator is disabled for this driver or environment.',
                errorCode: 'SANDBOX_SIMULATOR_DISABLED',
                statusCode: 403,
            );
        }

        /** @var SandboxPaymentGateway $sandbox */
        $sandbox = $this->gatewayManager->driver('sandbox');

        $payload = json_encode([
            'event' => 'payment.succeeded',
            'status' => 'succeeded',
            'amount' => (string) $intent->amount,
            'external_reference' => $intent->external_reference,
            'provider_reference' => 'SBX-'.now()->format('YmdHis').'-'.$intent->id,
        ], JSON_THROW_ON_ERROR);

        $timestamp = (string) now()->timestamp;
        $signature = $sandbox->signPayload($payload, $timestamp);

        return $this->handleWebhook('sandbox', $payload, $signature, $timestamp);
    }
}

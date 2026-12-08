<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\PaymentIntentResource;
use App\Models\Fine;
use App\Models\PaymentIntent;
use App\Models\User;
use App\Services\Payments\OnlinePaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OnlinePaymentController extends Controller
{
    public function __construct(public OnlinePaymentService $onlinePaymentService) {}

    public function checkout(Request $request, Fine $fine): JsonResponse
    {
        Gate::authorize('payOnline', $fine);

        $headerKey = $request->header('Idempotency-Key');
        $resolvedKey = $request->input('idempotency_key') ?? (is_string($headerKey) ? $headerKey : null);

        $request->merge(['idempotency_key' => $resolvedKey]);

        $validated = $request->validate([
            'idempotency_key' => ['nullable', 'string', 'max:120'],
            'driver' => ['nullable', 'string', 'in:sandbox'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        $intent = $this->onlinePaymentService->initiateCheckout(
            fine: $fine,
            actor: $actor,
            idempotencyKey: $validated['idempotency_key'] ?? null,
            driver: $validated['driver'] ?? null,
        );

        return (new PaymentIntentResource($intent))->response()->setStatusCode(201);
    }

    public function simulateSandbox(PaymentIntent $paymentIntent): PaymentIntentResource
    {
        $paymentIntent->loadMissing('fine');
        Gate::authorize('payOnline', $paymentIntent->fine);

        $completed = $this->onlinePaymentService->simulateSandboxCompletion($paymentIntent);

        return new PaymentIntentResource($completed);
    }

    public function webhook(Request $request, string $driver): JsonResponse
    {
        $signature = (string) $request->header('X-Payment-Signature', '');
        $timestamp = $request->header('X-Payment-Timestamp');
        $rawPayload = (string) $request->getContent();

        $intent = $this->onlinePaymentService->handleWebhook(
            driverName: $driver,
            rawPayload: $rawPayload,
            signature: $signature,
            timestamp: is_string($timestamp) ? $timestamp : null,
        );

        return response()->json([
            'message' => 'Webhook processed successfully.',
            'data' => new PaymentIntentResource($intent),
        ]);
    }
}

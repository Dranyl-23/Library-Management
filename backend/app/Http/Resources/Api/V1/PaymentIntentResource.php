<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentIntentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'fine_id' => $this->fine_id,
            'member_id' => $this->member_id,
            'driver' => $this->driver,
            'external_reference' => $this->external_reference,
            'idempotency_key' => $this->idempotency_key,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'status' => $this->status?->value ?? $this->status,
            'checkout_url' => $this->checkout_url,
            'simulator_enabled' => $this->driver === 'sandbox'
                && app()->environment(['local', 'testing'])
                && (bool) config('payments.drivers.sandbox.allow_simulator', false),
            'payment_id' => $this->payment_id,
            'completed_at' => $this->completed_at?->toIso8601String(),
            'payment' => new PaymentResource($this->whenLoaded('payment')),
            'fine' => new FineResource($this->whenLoaded('fine')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

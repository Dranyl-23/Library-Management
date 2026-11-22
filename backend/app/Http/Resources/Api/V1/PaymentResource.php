<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'fine_id' => $this->fine_id,
            'amount' => $this->amount,
            'method' => $this->method?->value ?? $this->method,
            'reference_number' => $this->reference_number,
            'received_by' => $this->received_by,
            'paid_at' => $this->paid_at?->toIso8601String(),
            'status' => $this->status?->value ?? $this->status,
            'voided_at' => $this->voided_at?->toIso8601String(),
            'voided_by' => $this->voided_by,
            'void_reason' => $this->void_reason,
            'fine' => new FineResource($this->whenLoaded('fine')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

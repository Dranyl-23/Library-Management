<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FineResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'borrowing_id' => $this->borrowing_id,
            'member_id' => $this->member_id,
            'amount' => $this->amount,
            'paid_amount' => $this->totalPaidAmount(),
            'remaining_balance' => $this->remainingBalance(),
            'reason' => $this->reason?->value ?? $this->reason,
            'status' => $this->status?->value ?? $this->status,
            'assessed_at' => $this->assessed_at?->toIso8601String(),
            'assessed_by' => $this->assessed_by,
            'waiver_remarks' => $this->waiver_remarks,
            'member' => new MemberResource($this->whenLoaded('member')),
            'borrowing' => new BorrowingResource($this->whenLoaded('borrowing')),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

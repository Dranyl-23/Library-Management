<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BorrowingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'member_id' => $this->member_id,
            'copy_id' => $this->copy_id,
            'borrowed_by' => $this->borrowed_by,
            'borrow_date' => $this->borrow_date?->toIso8601String(),
            'due_date' => $this->due_date?->toIso8601String(),
            'status' => $this->status?->value ?? $this->status,
            'renewed_count' => $this->renewed_count,
            'member' => new MemberResource($this->whenLoaded('member')),
            'copy' => new BookCopyResource($this->whenLoaded('copy')),
            'return_record' => new ReturnRecordResource($this->whenLoaded('returnRecord')),
            'fines' => FineResource::collection($this->whenLoaded('fines')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

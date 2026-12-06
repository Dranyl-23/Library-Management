<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookCopyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'book_id' => $this->book_id,
            'accession_number' => $this->accession_number,
            'barcode' => $this->barcode,
            'condition' => $this->condition?->value ?? $this->condition,
            'status' => $this->status?->value ?? $this->status,
            'acquired_at' => $this->acquired_at?->toDateString(),
            'notes' => $this->when($request->user()?->hasPermission('inventory.view') ?? false, $this->notes),
            'book' => new BookResource($this->whenLoaded('book')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

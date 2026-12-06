<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicBookCopyResource extends JsonResource
{
    /**
     * Strictly exposes only non-sensitive physical copy availability status.
     * Omits internal notes, barcodes, accession numbers, and acquisition metadata.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status?->value ?? $this->status,
        ];
    }
}

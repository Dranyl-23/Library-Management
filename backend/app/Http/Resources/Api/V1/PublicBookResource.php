<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicBookResource extends JsonResource
{
    /**
     * Strictly public OPAC representation of an active catalog title.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'isbn' => $this->isbn,
            'title' => $this->title,
            'description' => $this->description,
            'publication_year' => $this->publication_year,
            'edition' => $this->edition,
            'language' => $this->language,
            'cover_image_url' => $this->cover_image_path
                ? '/api/v1/public/books/'.$this->id.'/cover?v='.($this->updated_at?->timestamp ?? 1)
                : null,
            'category' => $this->whenLoaded('category', fn () => [
                'id' => $this->category->id,
                'name' => $this->category->name,
            ]),
            'publisher' => $this->whenLoaded('publisher', fn () => $this->publisher ? [
                'id' => $this->publisher->id,
                'name' => $this->publisher->name,
            ] : null),
            'authors' => $this->whenLoaded('authors', fn () => $this->authors->map(fn ($a) => [
                'id' => $a->id,
                'name' => $a->name,
            ])->values()),
            'total_copies_count' => $this->whenHas('total_copies_count', $this->total_copies_count),
            'available_copies_count' => $this->whenHas('available_copies_count', $this->available_copies_count),
            'copies' => PublicBookCopyResource::collection($this->whenLoaded('copies')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

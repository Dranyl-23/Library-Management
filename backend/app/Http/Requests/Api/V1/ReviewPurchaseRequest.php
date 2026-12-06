<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class ReviewPurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'review_notes' => ['nullable', 'string', 'max:1000'],
            'estimated_price' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'create_catalog_book' => ['nullable', 'boolean'],
            'category_id' => ['required_if:create_catalog_book,true', 'nullable', 'integer', 'exists:categories,id'],
        ];
    }
}

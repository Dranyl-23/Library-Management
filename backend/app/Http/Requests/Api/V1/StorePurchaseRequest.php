<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StorePurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('isbn') && is_string($this->input('isbn'))) {
            $normalized = preg_replace('/[^0-9Xx]/', '', strtoupper(trim($this->input('isbn')))) ?? '';
            $this->merge([
                'isbn' => $normalized !== '' ? $normalized : null,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:180'],
            'isbn' => ['nullable', 'string', 'max:20'],
            'publisher' => ['nullable', 'string', 'max:180'],
            'publication_year' => ['nullable', 'integer', 'min:1450', 'max:'.((int) date('Y') + 1)],
            'estimated_price' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999.99'],
            'justification' => ['nullable', 'string', 'max:1500'],
        ];
    }
}

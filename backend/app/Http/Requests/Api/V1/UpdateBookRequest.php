<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookRequest extends FormRequest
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
        $bookId = $this->route('book')?->id ?? $this->route('book');

        return [
            'isbn' => ['nullable', 'string', 'max:20', Rule::unique('books', 'isbn')->ignore($bookId)],
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'category_id' => ['sometimes', 'required', 'integer', 'exists:categories,id'],
            'publisher_id' => ['nullable', 'integer', 'exists:publishers,id'],
            'publication_year' => ['nullable', 'integer', 'min:1450', 'max:'.((int) date('Y') + 1)],
            'edition' => ['nullable', 'string', 'max:80'],
            'language' => ['nullable', 'string', 'max:60'],
            'author_ids' => ['sometimes', 'array', 'max:25'],
            'author_ids.*' => ['integer', 'exists:authors,id'],
        ];
    }
}

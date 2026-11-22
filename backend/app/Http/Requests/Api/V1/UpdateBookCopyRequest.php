<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\CopyCondition;
use App\Enums\CopyStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookCopyRequest extends FormRequest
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
        $copyId = $this->route('book_copy')?->id ?? $this->route('copy')?->id ?? $this->route('book_copy') ?? $this->route('copy');

        return [
            'accession_number' => ['sometimes', 'required', 'string', 'max:64', Rule::unique('book_copies', 'accession_number')->ignore($copyId)],
            'barcode' => ['nullable', 'string', 'max:64', Rule::unique('book_copies', 'barcode')->ignore($copyId)],
            'condition' => ['sometimes', Rule::enum(CopyCondition::class)],
            'status' => ['sometimes', Rule::enum(CopyStatus::class)],
            'acquired_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}

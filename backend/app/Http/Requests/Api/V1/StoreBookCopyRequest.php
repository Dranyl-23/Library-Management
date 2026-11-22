<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\CopyCondition;
use App\Enums\CopyStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookCopyRequest extends FormRequest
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
            'book_id' => ['required', 'integer', 'exists:books,id'],
            'accession_number' => ['required', 'string', 'max:64', 'unique:book_copies,accession_number'],
            'barcode' => ['nullable', 'string', 'max:64', 'unique:book_copies,barcode'],
            'condition' => ['nullable', Rule::enum(CopyCondition::class)],
            'status' => ['nullable', Rule::in([CopyStatus::Available->value, CopyStatus::Maintenance->value])],
            'acquired_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}

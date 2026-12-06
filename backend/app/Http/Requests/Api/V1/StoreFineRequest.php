<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\FineReason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFineRequest extends FormRequest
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
            'borrowing_id' => ['required', 'integer', 'exists:borrowings,id'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999.99'],
            'reason' => ['required', Rule::enum(FineReason::class)],
        ];
    }
}

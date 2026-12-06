<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\CopyCondition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReturnBorrowingRequest extends FormRequest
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
            'condition_on_return' => ['required', Rule::enum(CopyCondition::class)],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'damage_or_lost_fine_amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999.99'],
        ];
    }
}

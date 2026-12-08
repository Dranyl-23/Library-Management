<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreBorrowingRequest extends FormRequest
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
            'member_id' => ['required', 'integer', 'exists:members,id'],
            'copy_id' => ['required', 'integer', 'exists:book_copies,id'],
            'due_date' => ['nullable', 'date', 'after:now', 'before_or_equal:+2 years'],
        ];
    }
}

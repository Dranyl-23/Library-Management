<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\MembershipStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => strtolower(trim($this->input('email')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $member = $this->route('member');
        $memberId = is_object($member) ? $member->id : $member;
        $userId = is_object($member) ? $member->user_id : null;

        return [
            'email' => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'current_password' => ['nullable', 'string', 'max:255'],
            'member_number' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('members', 'member_number')->ignore($memberId)],
            'student_id' => ['nullable', 'string', 'max:50', Rule::unique('members', 'student_id')->ignore($memberId)],
            'first_name' => ['sometimes', 'required', 'string', 'max:100'],
            'last_name' => ['sometimes', 'required', 'string', 'max:100'],
            'contact_number' => ['sometimes', 'required', 'string', 'max:30'],
            'address' => ['sometimes', 'required', 'string', 'max:1000'],
            'course' => ['nullable', 'string', 'max:120'],
            'year_level' => ['nullable', 'string', 'max:50'],
            'membership_status' => ['sometimes', Rule::enum(MembershipStatus::class)],
        ];
    }
}

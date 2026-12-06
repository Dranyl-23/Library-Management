<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MemberResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'member_number' => $this->member_number,
            'student_id' => $this->student_id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => $this->full_name,
            'contact_number' => $this->contact_number,
            'address' => $this->address,
            'course' => $this->course,
            'year_level' => $this->year_level,
            'membership_status' => $this->membership_status?->value ?? $this->membership_status,
            'registered_at' => $this->registered_at?->toIso8601String(),
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'email' => $this->user->email,
                'status' => $this->user->status?->value ?? $this->user->status,
                'email_verified_at' => $this->user->email_verified_at?->toIso8601String(),
            ]),
            'active_borrowings_count' => $this->whenCounted('activeBorrowings'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

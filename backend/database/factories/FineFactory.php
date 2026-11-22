<?php

namespace Database\Factories;

use App\Enums\FineReason;
use App\Enums\FineStatus;
use App\Models\Borrowing;
use App\Models\Fine;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Fine>
 */
class FineFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'borrowing_id' => Borrowing::factory()->overdue(),
            'member_id' => Member::factory(),
            'amount' => '50.00',
            'reason' => FineReason::Overdue,
            'status' => FineStatus::Unpaid,
            'assessed_at' => now(),
            'assessed_by' => User::factory()->librarian(),
            'waiver_remarks' => null,
        ];
    }
}

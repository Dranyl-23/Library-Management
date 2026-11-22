<?php

namespace Database\Factories;

use App\Enums\BorrowingStatus;
use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Borrowing>
 */
class BorrowingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $borrowDate = now()->subDays(2);

        return [
            'member_id' => Member::factory(),
            'copy_id' => BookCopy::factory(),
            'borrowed_by' => User::factory()->librarian(),
            'borrow_date' => $borrowDate,
            'due_date' => (clone $borrowDate)->addDays((int) config('library.policies.loan_duration_days', 7)),
            'status' => BorrowingStatus::Active,
            'renewed_count' => 0,
        ];
    }

    public function returned(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BorrowingStatus::Returned,
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn (array $attributes) => [
            'borrow_date' => now()->subDays(14),
            'due_date' => now()->subDays(7),
            'status' => BorrowingStatus::Overdue,
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Enums\CopyCondition;
use App\Enums\CopyStatus;
use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookCopy>
 */
class BookCopyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'accession_number' => 'ACC-'.fake()->unique()->numerify('2026-#####'),
            'barcode' => 'BC-'.fake()->unique()->numerify('890######'),
            'condition' => CopyCondition::Good,
            'status' => CopyStatus::Available,
            'acquired_at' => now()->subMonths(3)->toDateString(),
            'notes' => null,
        ];
    }

    public function borrowed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CopyStatus::Borrowed,
        ]);
    }
}

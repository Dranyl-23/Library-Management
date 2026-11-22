<?php

namespace Database\Factories;

use App\Enums\CopyCondition;
use App\Models\Borrowing;
use App\Models\ReturnRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReturnRecord>
 */
class ReturnRecordFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'borrowing_id' => Borrowing::factory()->returned(),
            'processed_by' => User::factory()->librarian(),
            'return_date' => now(),
            'condition_on_return' => CopyCondition::Good,
            'remarks' => 'Returned in good condition.',
        ];
    }
}

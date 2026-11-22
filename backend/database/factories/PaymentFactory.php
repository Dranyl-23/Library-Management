<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Fine;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'fine_id' => Fine::factory(),
            'amount' => '50.00',
            'method' => PaymentMethod::Cash,
            'reference_number' => 'PAY-'.fake()->unique()->numerify('2026-######'),
            'received_by' => User::factory()->librarian(),
            'paid_at' => now(),
            'status' => PaymentStatus::Completed,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\Publisher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Publisher>
 */
class PublisherFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company().' Press',
            'address' => fake()->address(),
            'contact_number' => fake()->phoneNumber(),
            'email' => fake()->companyEmail(),
        ];
    }
}

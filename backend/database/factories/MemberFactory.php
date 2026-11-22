<?php

namespace Database\Factories;

use App\Enums\MembershipStatus;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->member(),
            'member_number' => 'MBR-'.fake()->unique()->numerify('2026-####'),
            'student_id' => 'STU-'.fake()->unique()->numerify('2026-#####'),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'contact_number' => fake()->phoneNumber(),
            'address' => fake()->address(),
            'course' => fake()->randomElement(['BS Computer Science', 'BS Information Technology', 'BS Information Systems', 'BS Computer Engineering']),
            'year_level' => fake()->randomElement(['1st Year', '2nd Year', '3rd Year', '4th Year']),
            'membership_status' => MembershipStatus::Active,
            'registered_at' => now(),
        ];
    }

    public function suspended(): static
    {
        return $this->state(fn (array $attributes) => [
            'membership_status' => MembershipStatus::Suspended,
        ]);
    }
}

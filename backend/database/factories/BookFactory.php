<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Category;
use App\Models\Publisher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'isbn' => fake()->unique()->isbn13(),
            'title' => ucwords(fake()->words(4, true)),
            'description' => fake()->paragraph(),
            'category_id' => Category::factory(),
            'publisher_id' => Publisher::factory(),
            'publication_year' => (int) fake()->year(),
            'edition' => fake()->randomElement(['1st Edition', '2nd Edition', '3rd Edition']),
            'language' => 'English',
            'archived_at' => null,
        ];
    }
}

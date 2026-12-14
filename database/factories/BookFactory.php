<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\School;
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
            'school_id' => School::factory(),
            'title' => fake()->sentence(3),
            'author' => fake()->name(),
            'isbn' => fake()->unique()->isbn13(),
            'publisher' => fake()->company(),
            'category' => fake()->randomElement(['Fiction', 'Science', 'Mathematics', 'History', 'Literature']),
            'is_active' => true,
        ];
    }
}

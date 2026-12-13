<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\School;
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
            'school_id' => School::factory(),
            'book_id' => Book::factory(),
            'accession_number' => 'ACC-'.fake()->unique()->numberBetween(1000, 999999),
            'barcode' => 'BC-'.fake()->unique()->numberBetween(1000, 999999),
            'status' => BookCopy::STATUS_AVAILABLE,
            'condition' => 'good',
        ];
    }
}

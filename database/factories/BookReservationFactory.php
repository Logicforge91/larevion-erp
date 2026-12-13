<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\BookLoan;
use App\Models\BookReservation;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookReservation>
 */
class BookReservationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'book_id' => Book::factory(),
            'borrower_type' => BookLoan::BORROWER_USER,
            'borrower_id' => fake()->numberBetween(1, 100000),
            'borrower_name' => fake()->name(),
            'reserved_at' => now(),
            'expires_at' => now()->addDays(7),
            'status' => BookReservation::STATUS_WAITING,
        ];
    }
}

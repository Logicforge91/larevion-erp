<?php

namespace Database\Factories;

use App\Models\BookCopy;
use App\Models\BookLoan;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookLoan>
 */
class BookLoanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $issuedAt = now()->subDays(3);

        return [
            'school_id' => School::factory(),
            'book_copy_id' => BookCopy::factory(),
            'borrower_type' => BookLoan::BORROWER_USER,
            'borrower_id' => fake()->numberBetween(1, 100000),
            'borrower_name' => fake()->name(),
            'issued_at' => $issuedAt,
            'due_at' => $issuedAt->copy()->addDays(14),
            'status' => BookLoan::STATUS_ISSUED,
        ];
    }

    public function overdue(): static
    {
        return $this->state(fn (): array => [
            'issued_at' => now()->subDays(20),
            'due_at' => now()->subDays(6),
            'status' => BookLoan::STATUS_OVERDUE,
        ]);
    }

    public function returned(): static
    {
        return $this->state(fn (): array => [
            'returned_at' => now(),
            'status' => BookLoan::STATUS_RETURNED,
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Models\JournalEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JournalEntry>
 */
class JournalEntryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => 1,
            'financial_year_id' => 1,
            'accounting_period_id' => 1,
            'sequence' => fake()->unique()->numberBetween(1, 999999),
            'entry_number' => fake()->unique()->numerify('JE-######'),
            'entry_date' => now()->toDateString(),
            'description' => fake()->sentence(),
            'reference_type' => null,
            'reference_id' => null,
            'status' => 'draft',
            'created_by' => null,
            'posted_by' => null,
            'reversed_by' => null,
            'reversal_of_id' => null,
            'posted_at' => null,
            'reversed_at' => null,
        ];
    }
}

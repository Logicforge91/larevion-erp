<?php

namespace Database\Factories;

use App\Models\JournalEntryLine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JournalEntryLine>
 */
class JournalEntryLineFactory extends Factory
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
            'journal_entry_id' => 1,
            'chart_of_account_id' => 1,
            'description' => fake()->sentence(),
            'debit_minor' => 100000,
            'credit_minor' => 0,
        ];
    }
}

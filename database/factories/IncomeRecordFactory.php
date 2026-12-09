<?php

namespace Database\Factories;

use App\Models\IncomeRecord;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IncomeRecord>
 */
class IncomeRecordFactory extends Factory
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
            'branch_id' => null,
            'income_category_id' => 1,
            'journal_entry_id' => null,
            'income_number' => fake()->unique()->numerify('INC-######'),
            'source' => fake()->company(),
            'description' => fake()->sentence(),
            'amount_minor' => 100000,
            'currency' => 'INR',
            'income_date' => now()->toDateString(),
            'status' => 'draft',
            'created_by' => null,
            'received_by' => null,
        ];
    }
}

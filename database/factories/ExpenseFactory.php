<?php

namespace Database\Factories;

use App\Models\Expense;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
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
            'expense_category_id' => 1,
            'journal_entry_id' => null,
            'expense_number' => fake()->unique()->numerify('EXP-######'),
            'vendor_name' => fake()->company(),
            'description' => fake()->sentence(),
            'amount_minor' => 100000,
            'currency' => 'INR',
            'expense_date' => now()->toDateString(),
            'status' => 'draft',
            'attachments' => null,
            'created_by' => null,
            'approved_by' => null,
            'approved_at' => null,
        ];
    }
}

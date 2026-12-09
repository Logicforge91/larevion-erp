<?php

namespace Database\Factories;

use App\Models\Budget;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Budget>
 */
class BudgetFactory extends Factory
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
            'chart_of_account_id' => 1,
            'allocated_amount_minor' => 1000000,
            'spent_amount_minor' => 0,
            'currency' => 'INR',
            'status' => 'draft',
            'notes' => fake()->optional()->sentence(),
        ];
    }
}

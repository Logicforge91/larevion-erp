<?php

namespace Database\Factories;

use App\Models\ExpenseCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExpenseCategory>
 */
class ExpenseCategoryFactory extends Factory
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
            'chart_of_account_id' => 1,
            'name' => fake()->unique()->words(2, true),
            'code' => fake()->unique()->bothify('EXP-###'),
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}

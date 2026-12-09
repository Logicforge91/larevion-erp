<?php

namespace Database\Factories;

use App\Models\IncomeCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IncomeCategory>
 */
class IncomeCategoryFactory extends Factory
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
            'code' => fake()->unique()->bothify('INC-###'),
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}

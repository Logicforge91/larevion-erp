<?php

namespace Database\Factories;

use App\Models\FeeType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeeType>
 */
class FeeTypeFactory extends Factory
{
    protected $model = FeeType::class;

    public function definition(): array
    {
        return [
            'school_id' => fake()->numberBetween(1, 20),
            'fee_category_id' => null,
            'name' => fake()->words(2, true),
            'code' => fake()->unique()->bothify('FEE-###'),
            'billing_cycle' => fake()->randomElement(['one_time', 'monthly', 'term', 'annual']),
            'default_amount' => fake()->randomFloat(2, 100, 50000),
            'is_optional' => false,
            'is_active' => true,
        ];
    }
}

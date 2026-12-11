<?php

namespace Database\Factories;

use App\Models\FeeInstallment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeeInstallment>
 */
class FeeInstallmentFactory extends Factory
{
    protected $model = FeeInstallment::class;

    public function definition(): array
    {
        return [
            'school_id' => fake()->numberBetween(1, 20),
            'fee_structure_id' => fake()->numberBetween(1, 20),
            'name' => fake()->randomElement(['Term 1', 'Term 2', 'Term 3']),
            'due_date' => fake()->dateTimeBetween('now', '+1 year')->format('Y-m-d'),
            'amount' => fake()->randomFloat(2, 100, 50000),
            'percentage' => null,
            'sort_order' => fake()->numberBetween(0, 3),
        ];
    }
}

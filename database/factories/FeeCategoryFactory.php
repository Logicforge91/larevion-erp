<?php

namespace Database\Factories;

use App\Models\FeeCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeeCategory>
 */
class FeeCategoryFactory extends Factory
{
    protected $model = FeeCategory::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'school_id' => fake()->numberBetween(1, 20),
            'name' => $name,
            'code' => fake()->unique()->bothify('CAT-###'),
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}

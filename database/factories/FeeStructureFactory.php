<?php

namespace Database\Factories;

use App\Models\FeeStructure;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeeStructure>
 */
class FeeStructureFactory extends Factory
{
    protected $model = FeeStructure::class;

    public function definition(): array
    {
        return [
            'school_id' => fake()->numberBetween(1, 20),
            'branch_id' => null,
            'academic_year_id' => fake()->numberBetween(1, 20),
            'academic_class_id' => null,
            'name' => fake()->words(3, true),
            'code' => fake()->unique()->bothify('STR-###'),
            'billing_cycle' => fake()->randomElement(['monthly', 'term', 'annual']),
            'status' => 'draft',
            'published_at' => null,
            'created_by' => null,
        ];
    }
}

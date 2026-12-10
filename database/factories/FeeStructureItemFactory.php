<?php

namespace Database\Factories;

use App\Models\FeeStructureItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeeStructureItem>
 */
class FeeStructureItemFactory extends Factory
{
    protected $model = FeeStructureItem::class;

    public function definition(): array
    {
        return [
            'school_id' => fake()->numberBetween(1, 20),
            'fee_structure_id' => fake()->numberBetween(1, 20),
            'fee_type_id' => fake()->numberBetween(1, 20),
            'name' => fake()->words(2, true),
            'amount' => fake()->randomFloat(2, 100, 50000),
            'is_optional' => false,
            'sort_order' => fake()->numberBetween(0, 10),
            'metadata' => null,
        ];
    }
}

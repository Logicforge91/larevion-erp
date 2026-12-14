<?php

namespace Database\Factories;

use App\Models\InventoryWarehouse;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryWarehouse>
 */
class InventoryWarehouseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'name' => fake()->unique()->words(2, true).' Store',
            'location' => fake()->city(),
            'is_active' => true,
        ];
    }
}

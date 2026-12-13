<?php

namespace Database\Factories;

use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryWarehouse;
use App\Models\School;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryItem>
 */
class InventoryItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'category_id' => InventoryCategory::factory(),
            'warehouse_id' => InventoryWarehouse::factory(),
            'supplier_id' => Supplier::factory(),
            'sku' => fake()->unique()->bothify('SKU-####'),
            'name' => fake()->words(2, true),
            'unit' => 'pcs',
            'unit_cost' => fake()->randomFloat(2, 10, 500),
            'reorder_level' => fake()->numberBetween(0, 10),
            'is_active' => true,
        ];
    }
}

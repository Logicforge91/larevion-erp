<?php

namespace Database\Factories;

use App\Models\InventoryItem;
use App\Models\School;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockMovement>
 */
class StockMovementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'inventory_item_id' => InventoryItem::factory(),
            'type' => StockMovement::TYPE_IN,
            'quantity' => fake()->numberBetween(1, 50),
            'moved_at' => now()->toDateString(),
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\MessMenu;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MessMenu>
 */
class MessMenuFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'menu_date' => now()->toDateString(),
            'meal_type' => 'lunch',
            'items' => fake()->sentence(),
        ];
    }
}

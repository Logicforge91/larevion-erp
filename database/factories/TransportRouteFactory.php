<?php

namespace Database\Factories;

use App\Models\School;
use App\Models\TransportRoute;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TransportRoute>
 */
class TransportRouteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'name' => fake()->unique()->words(2, true).' Route',
            'code' => 'R'.fake()->unique()->numberBetween(1, 9999),
            'start_point' => fake()->city(),
            'end_point' => 'School Campus',
            'distance_km' => fake()->randomFloat(2, 3, 60),
            'estimated_minutes' => fake()->numberBetween(20, 90),
            'status' => TransportRoute::STATUS_ACTIVE,
        ];
    }
}

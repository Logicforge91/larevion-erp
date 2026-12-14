<?php

namespace Database\Factories;

use App\Models\RouteStop;
use App\Models\School;
use App\Models\TransportRoute;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RouteStop>
 */
class RouteStopFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'transport_route_id' => TransportRoute::factory(),
            'name' => fake()->streetName().' Stop',
            'sequence' => fake()->numberBetween(1, 12),
        ];
    }
}

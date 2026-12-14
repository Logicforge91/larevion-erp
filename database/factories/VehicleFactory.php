<?php

namespace Database\Factories;

use App\Models\School;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'registration_number' => fake()->unique()->bothify('??##??####'),
            'type' => fake()->randomElement(['bus', 'van', 'minibus']),
            'make' => 'Tata',
            'model' => 'Starbus',
            'capacity' => fake()->numberBetween(12, 45),
            'fuel_type' => 'diesel',
            'status' => Vehicle::STATUS_ACTIVE,
            'odometer_km' => fake()->numberBetween(1000, 50000),
            'is_active' => true,
        ];
    }

    public function maintenance(): static
    {
        return $this->state(fn (): array => ['status' => Vehicle::STATUS_MAINTENANCE]);
    }
}

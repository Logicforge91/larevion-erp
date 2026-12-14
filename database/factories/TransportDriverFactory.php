<?php

namespace Database\Factories;

use App\Models\School;
use App\Models\TransportDriver;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TransportDriver>
 */
class TransportDriverFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'name' => fake()->name(),
            'phone' => fake()->numerify('98########'),
            'license_number' => fake()->unique()->bothify('DL##????####'),
            'license_expiry' => fake()->dateTimeBetween('+60 days', '+2 years'),
            'status' => TransportDriver::STATUS_ACTIVE,
        ];
    }
}

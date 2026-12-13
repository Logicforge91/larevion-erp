<?php

namespace Database\Factories;

use App\Models\Hostel;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Hostel>
 */
class HostelFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'name' => fake()->unique()->words(2, true).' Hostel',
            'type' => 'mixed',
            'status' => Hostel::STATUS_ACTIVE,
        ];
    }
}

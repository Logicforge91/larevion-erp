<?php

namespace Database\Factories;

use App\Models\Hostel;
use App\Models\HostelRoom;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HostelRoom>
 */
class HostelRoomFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'hostel_id' => Hostel::factory(),
            'room_number' => fake()->unique()->numerify('R-###'),
            'capacity' => fake()->numberBetween(2, 6),
            'status' => HostelRoom::STATUS_ACTIVE,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\Announcement;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Announcement>
 */
class AnnouncementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'title' => fake()->sentence(4),
            'body' => fake()->paragraph(),
            'audience' => 'all',
            'status' => Announcement::STATUS_DRAFT,
        ];
    }
}

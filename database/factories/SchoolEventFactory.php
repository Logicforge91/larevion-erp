<?php

namespace Database\Factories;

use App\Models\School;
use App\Models\SchoolEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolEvent>
 */
class SchoolEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'title' => fake()->sentence(3),
            'category' => 'academic',
            'event_date' => now()->addWeek()->toDateString(),
            'audience' => 'all',
            'status' => SchoolEvent::STATUS_DRAFT,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\JobOpening;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobOpening>
 */
class JobOpeningFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'title' => fake()->jobTitle(),
            'employment_type' => 'full_time',
            'status' => JobOpening::STATUS_DRAFT,
        ];
    }
}

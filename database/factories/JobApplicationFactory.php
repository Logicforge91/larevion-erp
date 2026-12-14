<?php

namespace Database\Factories;

use App\Models\JobApplication;
use App\Models\JobOpening;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobApplication>
 */
class JobApplicationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'job_opening_id' => JobOpening::factory(),
            'candidate_name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'status' => JobApplication::STATUS_APPLIED,
            'applied_at' => now()->toDateString(),
        ];
    }
}

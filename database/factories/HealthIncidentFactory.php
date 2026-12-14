<?php

namespace Database\Factories;

use App\Models\HealthIncident;
use App\Models\School;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HealthIncident>
 */
class HealthIncidentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'subject_type' => HealthIncident::TYPE_STUDENT,
            'student_id' => Student::factory(),
            'incident_at' => now(),
            'description' => fake()->sentence(6),
            'severity' => 'low',
            'status' => HealthIncident::STATUS_OPEN,
        ];
    }
}

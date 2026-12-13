<?php

namespace Database\Factories;

use App\Models\ClinicVisit;
use App\Models\School;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClinicVisit>
 */
class ClinicVisitFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'student_id' => Student::factory(),
            'visited_at' => now(),
            'reason' => fake()->sentence(2),
            'status' => ClinicVisit::STATUS_OPEN,
        ];
    }
}

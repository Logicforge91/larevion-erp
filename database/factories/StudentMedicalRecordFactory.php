<?php

namespace Database\Factories;

use App\Models\School;
use App\Models\Student;
use App\Models\StudentMedicalRecord;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentMedicalRecord>
 */
class StudentMedicalRecordFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'student_id' => Student::factory(),
            'conditions' => fake()->sentence(4),
            'allergies' => fake()->sentence(3),
            'medications' => fake()->sentence(3),
            'emergency_notes' => fake()->sentence(5),
        ];
    }
}

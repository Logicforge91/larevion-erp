<?php

namespace Database\Factories;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssignmentSubmission>
 */
class AssignmentSubmissionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'content' => fake()->paragraph(),
            'status' => 'submitted',
            'attempt' => 1,
            'is_late' => false,
            'submitted_at' => now(),
        ];
    }

    public function forAssignment(Assignment $assignment, Student $student): static
    {
        return $this->state(fn (): array => ['tenant_id' => $assignment->tenant_id, 'school_id' => $assignment->school_id, 'assignment_id' => $assignment->getKey(), 'student_id' => $student->getKey()]);
    }
}

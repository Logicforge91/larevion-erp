<?php

namespace Database\Factories;

use App\Models\Assignment;
use App\Models\AssignmentEvaluation;
use App\Models\AssignmentSubmission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssignmentEvaluation>
 */
class AssignmentEvaluationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'marks' => 0,
            'feedback' => fake()->optional()->sentence(),
            'status' => 'draft',
            'evaluated_at' => now(),
        ];
    }

    public function forSubmission(Assignment $assignment, AssignmentSubmission $submission, User $evaluator): static
    {
        return $this->state(fn (): array => [
            'tenant_id' => $assignment->tenant_id,
            'school_id' => $assignment->school_id,
            'assignment_id' => $assignment->getKey(),
            'submission_id' => $submission->getKey(),
            'evaluator_id' => $evaluator->getKey(),
        ]);
    }
}

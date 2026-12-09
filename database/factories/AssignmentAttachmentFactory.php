<?php

namespace Database\Factories;

use App\Models\Assignment;
use App\Models\AssignmentAttachment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssignmentAttachment>
 */
class AssignmentAttachmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'disk' => 'local',
            'path' => 'assignments/'.fake()->uuid().'.pdf',
            'original_name' => 'assignment.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1024,
            'processing_status' => 'pending',
        ];
    }

    public function forAssignment(Assignment $assignment): static
    {
        return $this->state(fn (): array => ['tenant_id' => $assignment->tenant_id, 'school_id' => $assignment->school_id, 'assignment_id' => $assignment->getKey()]);
    }

    public function uploadedBy(User $user): static
    {
        return $this->state(fn (): array => ['uploaded_by' => $user->getKey()]);
    }
}

<?php

namespace Database\Factories;

use App\Models\ApprovalWorkflow;
use App\Models\ApprovalWorkflowStage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApprovalWorkflowStage>
 */
class ApprovalWorkflowStageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'approval_workflow_id' => ApprovalWorkflow::factory(),
            'name' => 'Manager review',
            'position' => 1,
            'approver_type' => 'role',
            'approver_value' => 'principal',
            'minimum_approvals' => 1,
            'sla_hours' => 48,
            'conditions' => null,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\ApprovalAction;
use App\Models\ApprovalRequest;
use App\Models\ApprovalWorkflowStage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApprovalAction>
 */
class ApprovalActionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'approval_request_id' => ApprovalRequest::factory(),
            'approval_workflow_stage_id' => ApprovalWorkflowStage::factory(),
            'actor_id' => User::factory(),
            'action' => 'approve',
            'comment' => null,
            'metadata' => [],
            'acted_at' => now(),
        ];
    }
}

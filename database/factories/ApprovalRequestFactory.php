<?php

namespace Database\Factories;

use App\Models\ApprovalRequest;
use App\Models\ApprovalWorkflow;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApprovalRequest>
 */
class ApprovalRequestFactory extends Factory
{
    public function configure(): static
    {
        return $this->afterCreating(function (ApprovalRequest $request): void {
            $workflow = ApprovalWorkflow::withoutGlobalScopes()->findOrFail($request->approval_workflow_id);
            $stage = $workflow->stages()->first() ?? $workflow->stages()->create([
                'name' => 'Initial review',
                'position' => 1,
                'approver_type' => 'role',
                'approver_value' => 'principal',
            ]);
            $request->update(['current_stage_id' => $stage->getKey()]);
        });
    }

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'approval_workflow_id' => ApprovalWorkflow::factory(),
            'current_stage_id' => null,
            'tenant_id' => null,
            'school_id' => null,
            'requested_by' => User::factory(),
            'subject_type' => 'App\\Models\\Expense',
            'subject_id' => 1,
            'status' => 'pending',
            'context' => [],
            'submitted_at' => now(),
            'completed_at' => null,
        ];
    }
}

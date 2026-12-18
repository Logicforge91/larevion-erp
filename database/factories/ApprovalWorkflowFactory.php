<?php

namespace Database\Factories;

use App\Models\ApprovalWorkflow;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApprovalWorkflow>
 */
class ApprovalWorkflowFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => null,
            'school_id' => null,
            'created_by' => null,
            'module' => 'expenses',
            'name' => 'Expense approval workflow',
            'description' => fake()->sentence(),
            'conditions' => null,
            'version' => 1,
            'is_active' => true,
        ];
    }
}

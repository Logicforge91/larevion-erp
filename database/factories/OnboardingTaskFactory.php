<?php

namespace Database\Factories;

use App\Models\EmployeeOnboarding;
use App\Models\OnboardingTask;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OnboardingTask>
 */
class OnboardingTaskFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'employee_onboarding_id' => EmployeeOnboarding::factory(),
            'title' => fake()->sentence(3),
            'is_required' => true,
            'status' => OnboardingTask::STATUS_PENDING,
        ];
    }
}

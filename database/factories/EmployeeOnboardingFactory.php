<?php

namespace Database\Factories;

use App\Models\EmployeeOnboarding;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmployeeOnboarding>
 */
class EmployeeOnboardingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'user_id' => User::factory(),
            'start_date' => now()->toDateString(),
            'status' => EmployeeOnboarding::STATUS_PENDING,
        ];
    }
}

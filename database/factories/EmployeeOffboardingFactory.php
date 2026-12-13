<?php

namespace Database\Factories;

use App\Models\EmployeeOffboarding;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmployeeOffboarding>
 */
class EmployeeOffboardingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'user_id' => User::factory(),
            'reason' => fake()->sentence(),
            'last_working_day' => now()->addWeek()->toDateString(),
            'status' => EmployeeOffboarding::STATUS_PENDING,
        ];
    }
}

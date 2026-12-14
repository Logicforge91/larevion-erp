<?php

namespace Database\Factories;

use App\Models\EmployeeCertification;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmployeeCertification>
 */
class EmployeeCertificationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'user_id' => User::factory(),
            'title' => fake()->words(2, true),
            'issuer' => fake()->company(),
        ];
    }
}

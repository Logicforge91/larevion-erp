<?php

namespace Database\Factories;

use App\Models\SalaryStructure;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SalaryStructure>
 */
class SalaryStructureFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'user_id' => User::factory(),
            'basic_salary' => fake()->numberBetween(20000, 80000),
            'allowances' => [['name' => 'HRA', 'amount' => 6000]],
            'deductions' => [['name' => 'Provident Fund', 'amount' => 1800]],
            'effective_from' => now()->startOfYear()->toDateString(),
            'status' => SalaryStructure::STATUS_ACTIVE,
        ];
    }
}

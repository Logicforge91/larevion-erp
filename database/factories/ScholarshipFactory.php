<?php

namespace Database\Factories;

use App\Models\Scholarship;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Scholarship>
 */
class ScholarshipFactory extends Factory
{
    protected $model = Scholarship::class;

    public function definition(): array
    {
        return [
            'school_id' => fake()->numberBetween(1, 20),
            'branch_id' => null,
            'academic_year_id' => fake()->numberBetween(1, 20),
            'student_id' => fake()->numberBetween(1, 1000),
            'name' => fake()->words(2, true),
            'eligibility_criteria' => fake()->sentence(),
            'discount_type' => 'percent',
            'discount_value' => '25.00',
            'status' => 'pending',
            'starts_on' => now()->startOfYear()->toDateString(),
            'ends_on' => now()->endOfYear()->toDateString(),
            'approved_by' => null,
            'approved_at' => null,
            'created_by' => null,
        ];
    }
}

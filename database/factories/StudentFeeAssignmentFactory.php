<?php

namespace Database\Factories;

use App\Models\StudentFeeAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentFeeAssignment>
 */
class StudentFeeAssignmentFactory extends Factory
{
    protected $model = StudentFeeAssignment::class;

    public function definition(): array
    {
        return [
            'school_id' => fake()->numberBetween(1, 20),
            'branch_id' => null,
            'academic_year_id' => fake()->numberBetween(1, 20),
            'student_id' => fake()->numberBetween(1, 1000),
            'fee_structure_id' => fake()->numberBetween(1, 20),
            'status' => 'active',
            'discount_amount' => '0.00',
            'scholarship_amount' => '0.00',
            'starts_on' => now()->startOfYear()->toDateString(),
            'ends_on' => now()->endOfYear()->toDateString(),
            'assigned_by' => null,
            'metadata' => null,
        ];
    }
}

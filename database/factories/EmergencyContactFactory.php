<?php

namespace Database\Factories;

use App\Models\EmergencyContact;
use App\Models\School;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmergencyContact>
 */
class EmergencyContactFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'student_id' => Student::factory(),
            'name' => fake()->name(),
            'relationship' => 'parent',
            'phone' => fake()->phoneNumber(),
            'is_primary' => false,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\School;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'admission_number' => fake()->unique()->numerify('ADM#####'),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'date_of_birth' => fake()->dateTimeBetween('-12 years', '-6 years')->format('Y-m-d'),
            'gender' => fake()->randomElement(['male', 'female']),
            'admission_date' => now()->toDateString(),
            'class_name' => 'Class 1',
            'section' => 'A',
            'roll_number' => fake()->numberBetween(1, 40),
            'status' => 'active',
            'guardian_name' => fake()->name(),
            'guardian_phone' => fake()->phoneNumber(),
            'guardian_email' => fake()->safeEmail(),
        ];
    }
}

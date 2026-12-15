<?php

namespace Database\Factories;

use App\Models\AcademicClass;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicClass>
 */
class AcademicClassFactory extends Factory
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
            'name' => 'Class '.fake()->numberBetween(1, 12),
            'code' => 'CLS-'.fake()->unique()->numberBetween(100, 999),
            'capacity' => 40,
            'is_active' => true,
        ];
    }
}

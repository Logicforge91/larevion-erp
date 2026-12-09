<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'code' => fake()->unique()->bothify('COURSE-###'),
            'description' => fake()->optional()->paragraph(),
            'status' => 'draft',
            'visibility' => 'school',
        ];
    }

    public function forSchool(School $school): static
    {
        return $this->state(fn (): array => ['tenant_id' => $school->tenant_id, 'school_id' => $school->getKey()]);
    }
}

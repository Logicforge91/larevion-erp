<?php

namespace Database\Factories;

use App\Models\Lesson;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lesson>
 */
class LessonFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(5),
            'description' => fake()->optional()->paragraph(),
            'content' => fake()->optional()->paragraphs(2, true),
            'lesson_type' => 'text',
            'media_processing_status' => 'ready',
            'sort_order' => 1,
            'status' => 'draft',
        ];
    }
}

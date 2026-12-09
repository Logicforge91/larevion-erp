<?php

namespace Database\Factories;

use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'question_type' => 'single_choice',
            'prompt' => fake()->sentence(10),
            'marks' => 1,
            'sort_order' => 1,
            'evaluation_mode' => 'automatic',
        ];
    }
}

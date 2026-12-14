<?php

namespace Database\Factories;

use App\Models\MessageTemplate;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MessageTemplate>
 */
class MessageTemplateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'name' => fake()->unique()->words(2, true).' template',
            'channel' => 'in_app',
            'subject' => 'Notice',
            'body' => fake()->paragraph(),
            'is_active' => true,
        ];
    }
}

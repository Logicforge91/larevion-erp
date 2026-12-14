<?php

namespace Database\Factories;

use App\Models\CommunicationMessage;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CommunicationMessage>
 */
class CommunicationMessageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'subject' => fake()->sentence(3),
            'body' => fake()->paragraph(),
            'channel' => 'in_app',
            'audience' => 'all',
            'status' => CommunicationMessage::STATUS_DRAFT,
        ];
    }
}

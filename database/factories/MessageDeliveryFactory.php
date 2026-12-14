<?php

namespace Database\Factories;

use App\Models\CommunicationMessage;
use App\Models\MessageDelivery;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MessageDelivery>
 */
class MessageDeliveryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'communication_message_id' => CommunicationMessage::factory(),
            'recipient_label' => fake()->name(),
            'recipient_type' => 'user',
            'channel' => 'in_app',
            'status' => MessageDelivery::STATUS_SENT,
        ];
    }
}

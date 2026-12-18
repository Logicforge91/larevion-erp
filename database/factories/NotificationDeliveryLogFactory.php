<?php

namespace Database\Factories;

use App\Models\NotificationDeliveryLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotificationDeliveryLog>
 */
class NotificationDeliveryLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'channel' => 'email',
            'category' => 'general',
            'recipient' => fake()->safeEmail(),
            'subject' => fake()->sentence(4),
            'message' => fake()->sentence(12),
            'status' => NotificationDeliveryLog::STATUS_QUEUED,
            'queued_at' => now(),
        ];
    }
}

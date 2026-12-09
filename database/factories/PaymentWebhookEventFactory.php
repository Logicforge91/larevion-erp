<?php

namespace Database\Factories;

use App\Models\PaymentWebhookEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentWebhookEvent>
 */
class PaymentWebhookEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => 1,
            'payment_gateway_account_id' => null,
            'provider' => 'generic',
            'event_id' => 'evt_'.fake()->unique()->numerify('########'),
            'event_type' => 'payment.succeeded',
            'signature' => null,
            'payload' => [],
            'status' => 'received',
            'attempts' => 0,
            'error_message' => null,
            'received_at' => now(),
            'processed_at' => null,
        ];
    }
}

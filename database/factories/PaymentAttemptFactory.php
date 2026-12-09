<?php

namespace Database\Factories;

use App\Models\PaymentAttempt;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentAttempt>
 */
class PaymentAttemptFactory extends Factory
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
            'payment_id' => 1,
            'payment_gateway_account_id' => null,
            'attempt_number' => 1,
            'gateway_order_id' => 'order_'.fake()->unique()->bothify('????######'),
            'amount_minor' => 100000,
            'currency' => 'INR',
            'status' => 'created',
            'request_payload' => null,
            'response_payload' => null,
            'failure_code' => null,
            'failure_message' => null,
            'started_at' => now(),
            'completed_at' => null,
        ];
    }
}

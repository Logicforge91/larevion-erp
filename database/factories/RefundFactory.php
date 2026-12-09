<?php

namespace Database\Factories;

use App\Models\Refund;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Refund>
 */
class RefundFactory extends Factory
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
            'refund_request_id' => 1,
            'refund_number' => 'RFD-'.fake()->unique()->numerify('######'),
            'amount_minor' => 100000,
            'currency' => 'INR',
            'provider' => 'manual',
            'provider_refund_id' => null,
            'status' => 'succeeded',
            'processed_by' => null,
            'processed_at' => now(),
            'failure_message' => null,
            'metadata' => null,
        ];
    }
}

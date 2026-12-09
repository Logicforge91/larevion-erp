<?php

namespace Database\Factories;

use App\Models\RefundRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RefundRequest>
 */
class RefundRequestFactory extends Factory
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
            'amount_minor' => 100000,
            'currency' => 'INR',
            'reason' => fake()->sentence(),
            'status' => 'pending',
            'requested_by' => null,
            'approved_by' => null,
            'rejected_by' => null,
            'approved_at' => null,
            'rejected_at' => null,
            'decision_reason' => null,
            'metadata' => null,
        ];
    }
}

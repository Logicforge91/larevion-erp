<?php

namespace Database\Factories;

use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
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
            'branch_id' => null,
            'student_id' => null,
            'fee_invoice_id' => null,
            'payment_gateway_account_id' => null,
            'payment_number' => 'PAY-'.fake()->unique()->numerify('######'),
            'idempotency_key' => fake()->unique()->uuid(),
            'provider' => 'manual',
            'payment_method' => 'offline',
            'currency' => 'INR',
            'amount_minor' => 100000,
            'status' => 'succeeded',
            'provider_order_id' => null,
            'provider_payment_id' => null,
            'transaction_reference' => fake()->optional()->bothify('REF-####'),
            'failure_code' => null,
            'failure_message' => null,
            'metadata' => null,
            'initiated_by' => null,
            'confirmed_by' => null,
            'initiated_at' => now(),
            'confirmed_at' => now(),
            'failed_at' => null,
        ];
    }
}

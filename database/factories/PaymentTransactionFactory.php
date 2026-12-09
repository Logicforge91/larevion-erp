<?php

namespace Database\Factories;

use App\Models\PaymentTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentTransaction>
 */
class PaymentTransactionFactory extends Factory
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
            'transaction_type' => 'charge',
            'provider' => 'manual',
            'provider_transaction_id' => 'txn_'.fake()->unique()->numerify('########'),
            'transaction_reference' => fake()->bothify('REF-####'),
            'amount_minor' => 100000,
            'currency' => 'INR',
            'status' => 'succeeded',
            'raw_payload' => null,
            'processed_at' => now(),
        ];
    }
}

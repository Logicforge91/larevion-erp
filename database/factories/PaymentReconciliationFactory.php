<?php

namespace Database\Factories;

use App\Models\PaymentReconciliation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentReconciliation>
 */
class PaymentReconciliationFactory extends Factory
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
            'payment_id' => null,
            'provider' => 'manual',
            'external_reference' => 'STMT-'.fake()->unique()->numerify('######'),
            'statement_date' => today(),
            'amount_minor' => 100000,
            'currency' => 'INR',
            'status' => 'unmatched',
            'matched_by' => null,
            'matched_at' => null,
            'notes' => null,
            'raw_payload' => null,
        ];
    }
}

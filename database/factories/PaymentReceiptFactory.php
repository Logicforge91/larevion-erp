<?php

namespace Database\Factories;

use App\Models\PaymentReceipt;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentReceipt>
 */
class PaymentReceiptFactory extends Factory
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
            'fee_invoice_id' => null,
            'receipt_number' => 'RCT-'.fake()->unique()->numerify('######'),
            'amount_minor' => 100000,
            'currency' => 'INR',
            'issued_at' => now(),
            'issued_by' => null,
            'metadata' => null,
        ];
    }
}

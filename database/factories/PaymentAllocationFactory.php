<?php

namespace Database\Factories;

use App\Models\PaymentAllocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentAllocation>
 */
class PaymentAllocationFactory extends Factory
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
            'amount_minor' => 100000,
            'allocation_type' => 'advance',
            'allocated_by' => null,
            'allocated_at' => now(),
            'metadata' => null,
        ];
    }
}

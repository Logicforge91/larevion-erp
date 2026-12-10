<?php

namespace Database\Factories;

use App\Models\FeePenalty;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeePenalty>
 */
class FeePenaltyFactory extends Factory
{
    protected $model = FeePenalty::class;

    public function definition(): array
    {
        return [
            'school_id' => fake()->numberBetween(1, 20),
            'fee_invoice_id' => fake()->numberBetween(1, 1000),
            'name' => 'Late fee',
            'amount' => '100.00',
            'applied_on' => now()->toDateString(),
            'reason' => 'Payment received after due date.',
            'status' => 'applied',
            'created_by' => null,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\FeeAdjustment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeeAdjustment>
 */
class FeeAdjustmentFactory extends Factory
{
    protected $model = FeeAdjustment::class;

    public function definition(): array
    {
        return [
            'school_id' => fake()->numberBetween(1, 20),
            'fee_invoice_id' => fake()->numberBetween(1, 1000),
            'adjustment_type' => 'credit',
            'amount' => '500.00',
            'reason' => fake()->sentence(),
            'status' => 'pending',
            'approved_by' => null,
            'approved_at' => null,
            'created_by' => null,
        ];
    }
}

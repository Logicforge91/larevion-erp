<?php

namespace Database\Factories;

use App\Models\FeeDiscount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeeDiscount>
 */
class FeeDiscountFactory extends Factory
{
    protected $model = FeeDiscount::class;

    public function definition(): array
    {
        return [
            'school_id' => fake()->numberBetween(1, 20),
            'student_id' => fake()->numberBetween(1, 1000),
            'fee_invoice_id' => null,
            'name' => fake()->words(2, true),
            'discount_type' => 'fixed',
            'value' => '500.00',
            'amount' => '500.00',
            'reason' => fake()->sentence(),
            'status' => 'pending',
            'approved_by' => null,
            'approved_at' => null,
            'created_by' => null,
        ];
    }
}

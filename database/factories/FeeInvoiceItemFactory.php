<?php

namespace Database\Factories;

use App\Models\FeeInvoiceItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeeInvoiceItem>
 */
class FeeInvoiceItemFactory extends Factory
{
    protected $model = FeeInvoiceItem::class;

    public function definition(): array
    {
        $amount = fake()->randomFloat(2, 100, 50000);

        return [
            'school_id' => fake()->numberBetween(1, 20),
            'fee_invoice_id' => fake()->numberBetween(1, 1000),
            'fee_type_id' => null,
            'fee_structure_item_id' => null,
            'student_fee_assignment_id' => null,
            'fee_installment_id' => null,
            'description' => fake()->words(3, true),
            'amount' => $amount,
            'discount_amount' => '0.00',
            'net_amount' => $amount,
            'metadata' => null,
        ];
    }
}

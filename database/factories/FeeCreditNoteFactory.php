<?php

namespace Database\Factories;

use App\Models\FeeCreditNote;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeeCreditNote>
 */
class FeeCreditNoteFactory extends Factory
{
    protected $model = FeeCreditNote::class;

    public function definition(): array
    {
        return [
            'school_id' => fake()->numberBetween(1, 20),
            'fee_invoice_id' => fake()->numberBetween(1, 1000),
            'credit_note_number' => fake()->unique()->bothify('CN-####'),
            'amount' => '500.00',
            'reason' => fake()->sentence(),
            'status' => 'issued',
            'issued_by' => null,
            'applied_at' => null,
        ];
    }
}

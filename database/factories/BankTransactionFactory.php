<?php

namespace Database\Factories;

use App\Models\BankTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BankTransaction>
 */
class BankTransactionFactory extends Factory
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
            'bank_account_id' => 1,
            'bank_reconciliation_id' => null,
            'journal_entry_line_id' => null,
            'transaction_date' => now()->toDateString(),
            'external_id' => fake()->unique()->uuid(),
            'reference' => fake()->bothify('BANK-####'),
            'description' => fake()->sentence(),
            'amount_minor' => 100000,
            'direction' => 'inflow',
            'status' => 'unmatched',
            'source' => 'statement',
            'raw_payload' => null,
        ];
    }
}

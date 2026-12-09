<?php

namespace Database\Factories;

use App\Models\BankReconciliation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BankReconciliation>
 */
class BankReconciliationFactory extends Factory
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
            'statement_starts_on' => now()->startOfMonth()->toDateString(),
            'statement_ends_on' => now()->endOfMonth()->toDateString(),
            'opening_balance_minor' => 0,
            'closing_balance_minor' => 100000,
            'matched_count' => 0,
            'unmatched_amount_minor' => 100000,
            'status' => 'draft',
            'created_by' => null,
            'completed_by' => null,
            'completed_at' => null,
        ];
    }
}

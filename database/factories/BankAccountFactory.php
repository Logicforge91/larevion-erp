<?php

namespace Database\Factories;

use App\Models\BankAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BankAccount>
 */
class BankAccountFactory extends Factory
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
            'chart_of_account_id' => 1,
            'name' => fake()->unique()->words(2, true),
            'bank_name' => fake()->company(),
            'account_number' => fake()->numerify('############'),
            'currency' => 'INR',
            'opening_balance_minor' => 0,
            'is_active' => true,
        ];
    }
}

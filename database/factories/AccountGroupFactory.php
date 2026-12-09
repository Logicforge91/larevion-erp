<?php

namespace Database\Factories;

use App\Models\AccountGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccountGroup>
 */
class AccountGroupFactory extends Factory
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
            'name' => fake()->unique()->words(2, true),
            'code' => fake()->unique()->bothify('GRP-###'),
            'account_type' => 'asset',
            'normal_balance' => 'debit',
            'description' => fake()->sentence(),
            'is_system' => false,
            'is_active' => true,
        ];
    }
}

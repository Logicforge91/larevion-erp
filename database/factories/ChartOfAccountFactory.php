<?php

namespace Database\Factories;

use App\Models\ChartOfAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChartOfAccount>
 */
class ChartOfAccountFactory extends Factory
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
            'account_group_id' => 1,
            'parent_id' => null,
            'name' => fake()->unique()->words(2, true),
            'code' => fake()->unique()->numerify('###'),
            'account_type' => 'asset',
            'normal_balance' => 'debit',
            'is_system' => false,
            'is_active' => true,
            'description' => fake()->sentence(),
        ];
    }
}

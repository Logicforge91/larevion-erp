<?php

namespace Database\Factories;

use App\Models\PaymentGatewayAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentGatewayAccount>
 */
class PaymentGatewayAccountFactory extends Factory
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
            'branch_id' => null,
            'account_key' => 'default',
            'provider' => 'generic',
            'display_name' => 'Generic gateway',
            'mode' => 'test',
            'merchant_id' => null,
            'credentials' => null,
            'webhook_secret' => null,
            'settings' => null,
            'is_active' => true,
        ];
    }
}

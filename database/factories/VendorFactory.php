<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Vendor>
 */
class VendorFactory extends Factory
{
    protected $model = Vendor::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $businessName = fake()->unique()->company();

        return [
            'user_id' => User::factory()->state(['role' => 'vendor']),
            'business_name' => $businessName,
            'slug' => Str::slug($businessName),
            'email' => fake()->unique()->safeEmail(),
            'status' => 'active',
            'commission_rate' => 10,
        ];
    }
}

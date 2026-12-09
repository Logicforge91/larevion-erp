<?php

namespace Database\Factories;

use App\Models\Vendor;
use App\Models\VendorProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VendorProduct>
 */
class VendorProductFactory extends Factory
{
    protected $model = VendorProduct::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vendor_id' => Vendor::factory(),
            'sku' => fake()->unique()->bothify('SKU-####'),
            'name' => fake()->words(3, true),
            'category' => fake()->randomElement(['Books', 'Uniforms', 'Stationery']),
            'description' => fake()->sentence(),
            'price' => '499.00',
            'cost' => '250.00',
            'stock_quantity' => 25,
            'low_stock_threshold' => 5,
            'status' => 'active',
            'is_school_eligible' => true,
        ];
    }
}

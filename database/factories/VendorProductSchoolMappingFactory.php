<?php

namespace Database\Factories;

use App\Models\School;
use App\Models\Vendor;
use App\Models\VendorProduct;
use App\Models\VendorProductSchoolMapping;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VendorProductSchoolMapping>
 */
class VendorProductSchoolMappingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vendor_id' => Vendor::factory(),
            'vendor_product_id' => VendorProduct::factory(),
            'school_id' => School::factory(),
            'branch_id' => null,
            'class_eligibility' => null,
            'price' => null,
            'status' => 'active',
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (VendorProductSchoolMapping $mapping): void {
            $mapping->vendor_id = VendorProduct::query()->find($mapping->vendor_product_id)?->vendor_id ?? $mapping->vendor_id;
        });
    }
}

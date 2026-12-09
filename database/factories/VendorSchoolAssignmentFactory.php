<?php

namespace Database\Factories;

use App\Models\School;
use App\Models\Vendor;
use App\Models\VendorSchoolAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VendorSchoolAssignment>
 */
class VendorSchoolAssignmentFactory extends Factory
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
            'school_id' => School::factory(),
            'status' => 'active',
            'approved_by' => null,
            'approved_at' => now(),
            'notes' => null,
        ];
    }
}

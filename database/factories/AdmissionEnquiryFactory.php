<?php

namespace Database\Factories;

use App\Models\AdmissionEnquiry;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AdmissionEnquiry>
 */
class AdmissionEnquiryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'name' => fake()->name(),
            'guardian_name' => fake()->name(),
            'contact' => fake()->phoneNumber(),
            'class_name' => 'Class 1',
            'status' => AdmissionEnquiry::STATUS_NEW,
        ];
    }
}

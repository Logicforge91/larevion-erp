<?php

namespace Database\Factories;

use App\Models\FrontOfficeComplaint;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FrontOfficeComplaint>
 */
class FrontOfficeComplaintFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'complaint_number' => 'CMP-'.fake()->unique()->numerify('######'),
            'complainant_name' => fake()->name(),
            'category' => 'general',
            'subject' => 'General complaint',
            'description' => fake()->sentence(),
            'status' => FrontOfficeComplaint::STATUS_OPEN,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\School;
use App\Models\VisitorPass;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VisitorPass>
 */
class VisitorPassFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'pass_number' => 'VP-'.fake()->unique()->numerify('######'),
            'visitor_name' => fake()->name(),
            'contact' => fake()->phoneNumber(),
            'purpose' => 'Meeting',
            'status' => VisitorPass::STATUS_EXPECTED,
        ];
    }
}

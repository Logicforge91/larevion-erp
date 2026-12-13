<?php

namespace Database\Factories;

use App\Models\FrontOfficeAppointment;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FrontOfficeAppointment>
 */
class FrontOfficeAppointmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'title' => 'Parent meeting',
            'requester_name' => fake()->name(),
            'requester_type' => 'parent',
            'scheduled_at' => now()->addDay(),
            'status' => FrontOfficeAppointment::STATUS_REQUESTED,
        ];
    }
}

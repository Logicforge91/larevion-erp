<?php

namespace Database\Factories;

use App\Models\PickupChangeRequest;
use App\Models\School;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PickupChangeRequest>
 */
class PickupChangeRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'student_id' => Student::factory(),
            'requested_by_name' => fake()->name(),
            'authorized_person_name' => fake()->name(),
            'relationship' => 'Guardian',
            'status' => PickupChangeRequest::STATUS_PENDING,
        ];
    }
}

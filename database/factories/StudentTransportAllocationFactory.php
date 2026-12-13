<?php

namespace Database\Factories;

use App\Models\School;
use App\Models\Student;
use App\Models\StudentTransportAllocation;
use App\Models\TransportRoute;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentTransportAllocation>
 */
class StudentTransportAllocationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'student_id' => Student::factory(),
            'transport_route_id' => TransportRoute::factory(),
            'status' => StudentTransportAllocation::STATUS_ACTIVE,
            'starts_on' => now()->toDateString(),
        ];
    }
}

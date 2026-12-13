<?php

namespace Database\Factories;

use App\Models\Hostel;
use App\Models\HostelAllocation;
use App\Models\HostelRoom;
use App\Models\School;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HostelAllocation>
 */
class HostelAllocationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'hostel_id' => Hostel::factory(),
            'hostel_room_id' => HostelRoom::factory(),
            'student_id' => Student::factory(),
            'status' => HostelAllocation::STATUS_ACTIVE,
            'allocated_on' => now()->toDateString(),
        ];
    }
}

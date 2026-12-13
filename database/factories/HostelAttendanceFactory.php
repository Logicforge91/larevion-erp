<?php

namespace Database\Factories;

use App\Models\Hostel;
use App\Models\HostelAttendance;
use App\Models\School;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HostelAttendance>
 */
class HostelAttendanceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'hostel_id' => Hostel::factory(),
            'student_id' => Student::factory(),
            'attendance_date' => now()->toDateString(),
            'status' => HostelAttendance::STATUS_PRESENT,
        ];
    }
}

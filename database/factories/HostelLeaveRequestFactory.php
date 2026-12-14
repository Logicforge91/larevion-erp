<?php

namespace Database\Factories;

use App\Models\HostelLeaveRequest;
use App\Models\School;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HostelLeaveRequest>
 */
class HostelLeaveRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'student_id' => Student::factory(),
            'request_type' => HostelLeaveRequest::TYPE_LEAVE,
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->addDays(2)->toDateString(),
            'reason' => fake()->sentence(),
            'status' => HostelLeaveRequest::STATUS_PENDING,
        ];
    }
}

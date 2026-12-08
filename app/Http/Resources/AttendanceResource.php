<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'student_id' => $this->student_id,
            'student' => $this->whenLoaded('student', fn (): array => ['name' => $this->student->full_name, 'admission_number' => $this->student->admission_number]),
            'attendance_date' => $this->attendance_date?->toDateString(),
            'period' => $this->period,
            'status' => $this->status,
            'workflow_status' => $this->workflow_status,
            'remarks' => $this->remarks,
            'submitted_at' => $this->submitted_at?->toISOString(),
            'approved_at' => $this->approved_at?->toISOString(),
        ];
    }
}

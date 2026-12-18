<?php

namespace App\Http\Requests\Transport;

use App\Models\StudentTransportAllocation;
use Illuminate\Validation\Rule;

class AllocationRequest extends TransportFormRequest
{
    public function rules(): array
    {
        return [
            'student_id' => [$this->requiredOnCreate(), 'integer', Rule::exists('students', 'id')->where('school_id', $this->schoolId())],
            'transport_route_id' => [$this->requiredOnCreate(), 'integer', Rule::exists('transport_routes', 'id')->where('school_id', $this->schoolId())],
            'route_stop_id' => ['nullable', 'integer', Rule::exists('route_stops', 'id')->where('school_id', $this->schoolId())],
            'status' => ['sometimes', 'string', Rule::in(StudentTransportAllocation::STATUSES)],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'pickup_address' => ['nullable', 'string', 'max:255'],
            'drop_address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}

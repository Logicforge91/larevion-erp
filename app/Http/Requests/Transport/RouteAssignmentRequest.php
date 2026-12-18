<?php

namespace App\Http\Requests\Transport;

use Illuminate\Validation\Rule;

class RouteAssignmentRequest extends TransportFormRequest
{
    public function rules(): array
    {
        return [
            'vehicle_id' => ['nullable', 'integer', Rule::exists('vehicles', 'id')->where('school_id', $this->schoolId())],
            'driver_id' => ['nullable', 'integer', Rule::exists('transport_drivers', 'id')->where('school_id', $this->schoolId())],
        ];
    }
}

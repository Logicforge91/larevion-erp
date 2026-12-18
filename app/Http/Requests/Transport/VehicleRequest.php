<?php

namespace App\Http\Requests\Transport;

use App\Models\Vehicle;
use Illuminate\Validation\Rule;

class VehicleRequest extends TransportFormRequest
{
    public function rules(): array
    {
        return [
            'registration_number' => [$this->requiredOnCreate(), 'string', 'max:30', Rule::unique('vehicles', 'registration_number')->where('school_id', $this->schoolId())->ignore($this->routeId('vehicle'))],
            'type' => ['nullable', 'string', 'max:40'],
            'make' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:200'],
            'fuel_type' => ['nullable', 'string', 'max:20'],
            'status' => ['sometimes', 'string', Rule::in(Vehicle::STATUSES)],
            'insurance_expiry' => ['nullable', 'date'],
            'fitness_expiry' => ['nullable', 'date'],
            'odometer_km' => ['nullable', 'integer', 'min:0'],
            'gps_device_id' => ['nullable', 'string', 'max:80'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}

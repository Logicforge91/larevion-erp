<?php

namespace App\Http\Requests\Transport;

use App\Models\VehicleMaintenance;
use Illuminate\Validation\Rule;

class MaintenanceRequest extends TransportFormRequest
{
    public function rules(): array
    {
        return [
            'vehicle_id' => [$this->requiredOnCreate(), 'integer', Rule::exists('vehicles', 'id')->where('school_id', $this->schoolId())],
            'type' => ['sometimes', 'string', Rule::in(VehicleMaintenance::TYPES)],
            'title' => [$this->requiredOnCreate(), 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'vendor' => ['nullable', 'string', 'max:255'],
            'odometer_km' => ['nullable', 'integer', 'min:0'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'serviced_on' => ['nullable', 'date'],
            'next_due_on' => ['nullable', 'date'],
            'status' => ['sometimes', 'string', Rule::in(VehicleMaintenance::STATUSES)],
        ];
    }
}

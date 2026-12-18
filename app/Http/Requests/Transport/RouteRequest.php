<?php

namespace App\Http\Requests\Transport;

use App\Models\TransportRoute;
use Illuminate\Validation\Rule;

class RouteRequest extends TransportFormRequest
{
    public function rules(): array
    {
        return [
            'name' => [$this->requiredOnCreate(), 'string', 'max:255'],
            'code' => [$this->requiredOnCreate(), 'string', 'max:30', Rule::unique('transport_routes', 'code')->where('school_id', $this->schoolId())->ignore($this->routeId('route'))],
            'vehicle_id' => ['nullable', 'integer', Rule::exists('vehicles', 'id')->where('school_id', $this->schoolId())],
            'driver_id' => ['nullable', 'integer', Rule::exists('transport_drivers', 'id')->where('school_id', $this->schoolId())],
            'start_point' => ['nullable', 'string', 'max:255'],
            'end_point' => ['nullable', 'string', 'max:255'],
            'distance_km' => ['nullable', 'numeric', 'min:0'],
            'estimated_minutes' => ['nullable', 'integer', 'min:0'],
            'status' => ['sometimes', 'string', Rule::in(TransportRoute::STATUSES)],
        ];
    }
}

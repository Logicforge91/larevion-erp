<?php

namespace App\Http\Requests\Transport;

use App\Models\TransportDriver;
use Illuminate\Validation\Rule;

class DriverRequest extends TransportFormRequest
{
    public function rules(): array
    {
        return [
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $this->schoolId())],
            'name' => [$this->requiredOnCreate(), 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'license_number' => ['nullable', 'string', 'max:60', Rule::unique('transport_drivers', 'license_number')->where('school_id', $this->schoolId())->ignore($this->routeId('driver'))],
            'license_expiry' => ['nullable', 'date'],
            'status' => ['sometimes', 'string', Rule::in(TransportDriver::STATUSES)],
            'notes' => ['nullable', 'string'],
        ];
    }
}

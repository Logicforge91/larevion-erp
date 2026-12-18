<?php

namespace App\Http\Requests\Transport;

class StopRequest extends TransportFormRequest
{
    public function rules(): array
    {
        return [
            'name' => [$this->requiredOnCreate(), 'string', 'max:255'],
            'sequence' => ['sometimes', 'integer', 'min:1'],
            'pickup_time' => ['nullable', 'date_format:H:i:s,H:i'],
            'drop_time' => ['nullable', 'date_format:H:i:s,H:i'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'distance_km' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}

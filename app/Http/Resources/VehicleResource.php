<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VehicleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'school_id' => $this->school_id,
            'registration_number' => $this->registration_number,
            'type' => $this->type,
            'make' => $this->make,
            'model' => $this->model,
            'capacity' => $this->capacity,
            'fuel_type' => $this->fuel_type,
            'status' => $this->status,
            'insurance_expiry' => $this->insurance_expiry?->toDateString(),
            'fitness_expiry' => $this->fitness_expiry?->toDateString(),
            'odometer_km' => $this->odometer_km,
            'gps_device_id' => $this->gps_device_id,
            'is_active' => $this->is_active,
        ];
    }
}

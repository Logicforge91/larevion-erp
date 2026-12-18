<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VehicleMaintenanceResource extends JsonResource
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
            'vehicle_id' => $this->vehicle_id,
            'type' => $this->type,
            'title' => $this->title,
            'description' => $this->description,
            'vendor' => $this->vendor,
            'odometer_km' => $this->odometer_km,
            'cost' => $this->cost,
            'serviced_on' => $this->serviced_on?->toDateString(),
            'next_due_on' => $this->next_due_on?->toDateString(),
            'status' => $this->status,
            'vehicle' => VehicleResource::make($this->whenLoaded('vehicle')),
        ];
    }
}

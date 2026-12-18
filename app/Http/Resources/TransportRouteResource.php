<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransportRouteResource extends JsonResource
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
            'driver_id' => $this->driver_id,
            'name' => $this->name,
            'code' => $this->code,
            'start_point' => $this->start_point,
            'end_point' => $this->end_point,
            'distance_km' => $this->distance_km,
            'estimated_minutes' => $this->estimated_minutes,
            'status' => $this->status,
            'active_allocations_count' => $this->when(isset($this->active_allocations_count), $this->active_allocations_count),
            'vehicle' => VehicleResource::make($this->whenLoaded('vehicle')),
            'driver' => TransportDriverResource::make($this->whenLoaded('driver')),
            'stops' => RouteStopResource::collection($this->whenLoaded('stops')),
        ];
    }
}

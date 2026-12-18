<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentTransportAllocationResource extends JsonResource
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
            'student_id' => $this->student_id,
            'transport_route_id' => $this->transport_route_id,
            'route_stop_id' => $this->route_stop_id,
            'status' => $this->status,
            'starts_on' => $this->starts_on?->toDateString(),
            'ends_on' => $this->ends_on?->toDateString(),
            'pickup_address' => $this->pickup_address,
            'drop_address' => $this->drop_address,
            'notes' => $this->notes,
            'student' => $this->whenLoaded('student', fn (): array => [
                'id' => $this->student->id,
                'name' => $this->student->full_name,
                'admission_number' => $this->student->admission_number,
            ]),
            'transport_route' => TransportRouteResource::make($this->whenLoaded('transportRoute')),
            'route_stop' => RouteStopResource::make($this->whenLoaded('routeStop')),
        ];
    }
}

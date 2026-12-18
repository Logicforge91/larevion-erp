<?php

namespace App\Http\Controllers\Api\V1\Transport;

use App\Http\Resources\TransportRouteResource;
use App\Models\TransportRoute;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OverviewController extends TransportController
{
    public function dashboard(Request $request): JsonResponse
    {
        return $this->success($this->transport->dashboardStats($this->school($request)));
    }

    public function tracking(Request $request): JsonResponse
    {
        $school = $this->school($request);
        $routes = TransportRoute::query()->where('school_id', $school->getKey())
            ->where('status', TransportRoute::STATUS_ACTIVE)
            ->with(['vehicle', 'driver', 'stops'])
            ->withCount('activeAllocations')
            ->orderBy('name')
            ->get()
            ->map(fn (TransportRoute $route): array => [
                'route' => TransportRouteResource::make($route)->resolve($request),
                'gps_device_id' => $route->vehicle?->gps_device_id,
                'tracking_available' => filled($route->vehicle?->gps_device_id),
            ]);

        return $this->success($routes->values()->all());
    }
}

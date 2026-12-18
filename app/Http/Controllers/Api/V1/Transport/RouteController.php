<?php

namespace App\Http\Controllers\Api\V1\Transport;

use App\Http\Requests\Transport\RouteAssignmentRequest;
use App\Http\Requests\Transport\RouteRequest;
use App\Http\Requests\Transport\StopRequest;
use App\Http\Resources\RouteStopResource;
use App\Http\Resources\TransportRouteResource;
use App\Models\RouteStop;
use App\Models\TransportRoute;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RouteController extends TransportController
{
    public function index(Request $request): JsonResponse
    {
        $school = $this->school($request);
        $query = TransportRoute::query()->where('school_id', $school->getKey())
            ->with(['vehicle', 'driver', 'stops'])
            ->withCount('activeAllocations')
            ->orderBy('name');
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return $this->paginatedResponse($query->paginate($this->apiPerPage($request)), fn (TransportRoute $route): array => TransportRouteResource::make($route)->resolve($request));
    }

    public function store(RouteRequest $request): JsonResponse
    {
        $route = $this->transport->createRoute($request->school(), $request->validated())->load(['vehicle', 'driver', 'stops']);

        return $this->created(TransportRouteResource::make($route)->resolve($request));
    }

    public function update(RouteRequest $request, int $id): JsonResponse
    {
        $school = $request->school();
        $route = $this->transport->updateRoute($school, $this->workspace->route($school, $id, 'update'), $request->validated())->load(['vehicle', 'driver', 'stops']);

        return $this->success(TransportRouteResource::make($route)->resolve($request));
    }

    public function assign(RouteAssignmentRequest $request, int $id): JsonResponse
    {
        $school = $request->school();
        $data = $request->validated();
        $route = $this->transport->assignRouteResources($school, $this->workspace->route($school, $id, 'update'), $data['vehicle_id'] ?? null, $data['driver_id'] ?? null)->load(['vehicle', 'driver']);

        return $this->success(TransportRouteResource::make($route)->resolve($request));
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $school = $this->school($request);
        $this->transport->deleteRoute($school, $this->workspace->route($school, $id, 'delete'));

        return $this->successMessage('Route deleted.');
    }

    public function stops(Request $request, int $id): JsonResponse
    {
        $school = $this->school($request);
        $route = $this->workspace->route($school, $id);

        return $this->paginatedResponse($route->stops()->paginate($this->lookupPerPage($request)), fn (RouteStop $stop): array => RouteStopResource::make($stop)->resolve($request));
    }

    public function storeStop(StopRequest $request, int $id): JsonResponse
    {
        $school = $request->school();
        $stop = $this->transport->createStop($school, $this->workspace->route($school, $id), $request->validated());

        return $this->created(RouteStopResource::make($stop)->resolve($request));
    }

    public function updateStop(StopRequest $request, int $id): JsonResponse
    {
        $school = $request->school();
        $stop = $this->transport->updateStop($school, $this->workspace->stop($school, $id, 'update'), $request->validated());

        return $this->success(RouteStopResource::make($stop)->resolve($request));
    }

    public function destroyStop(Request $request, int $id): JsonResponse
    {
        $school = $this->school($request);
        $this->transport->deleteStop($school, $this->workspace->stop($school, $id, 'delete'));

        return $this->successMessage('Stop deleted.');
    }
}

<?php

namespace App\Http\Controllers\Api\V1\Transport;

use App\Http\Requests\Transport\MaintenanceRequest;
use App\Http\Resources\VehicleMaintenanceResource;
use App\Models\VehicleMaintenance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MaintenanceController extends TransportController
{
    public function index(Request $request): JsonResponse
    {
        $school = $this->school($request);
        $query = VehicleMaintenance::query()->where('school_id', $school->getKey())->with('vehicle')->orderByDesc('serviced_on');
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('vehicle_id')) {
            $query->where('vehicle_id', $request->integer('vehicle_id'));
        }

        return $this->paginatedResponse($query->paginate($this->apiPerPage($request)), fn (VehicleMaintenance $maintenance): array => VehicleMaintenanceResource::make($maintenance)->resolve($request));
    }

    public function store(MaintenanceRequest $request): JsonResponse
    {
        $school = $request->school();
        $data = $request->validated();
        $vehicle = $this->workspace->vehicle($school, (int) $data['vehicle_id']);
        unset($data['vehicle_id']);

        return $this->created(VehicleMaintenanceResource::make($this->transport->createMaintenance($school, $vehicle, $data)->load('vehicle'))->resolve($request));
    }

    public function update(MaintenanceRequest $request, int $id): JsonResponse
    {
        $school = $request->school();
        $data = $request->validated();
        unset($data['vehicle_id']);

        return $this->success(VehicleMaintenanceResource::make($this->transport->updateMaintenance($school, $this->workspace->maintenance($school, $id, 'update'), $data)->load('vehicle'))->resolve($request));
    }
}

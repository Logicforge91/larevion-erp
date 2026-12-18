<?php

namespace App\Http\Controllers\Api\V1\Transport;

use App\Http\Requests\Transport\DriverRequest;
use App\Http\Requests\Transport\VehicleRequest;
use App\Http\Resources\TransportDriverResource;
use App\Http\Resources\VehicleResource;
use App\Models\TransportDriver;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VehicleController extends TransportController
{
    public function index(Request $request): JsonResponse
    {
        $school = $this->school($request);
        $query = Vehicle::query()->where('school_id', $school->getKey())->orderBy('registration_number');
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('search')) {
            $query->where('registration_number', 'like', '%'.$request->string('search')->toString().'%');
        }

        return $this->paginatedResponse($query->paginate($this->apiPerPage($request)), fn (Vehicle $vehicle): array => VehicleResource::make($vehicle)->resolve($request));
    }

    public function store(VehicleRequest $request): JsonResponse
    {
        return $this->created(VehicleResource::make($this->transport->createVehicle($request->school(), $request->validated()))->resolve($request));
    }

    public function update(VehicleRequest $request, int $id): JsonResponse
    {
        $school = $request->school();
        $vehicle = $this->workspace->vehicle($school, $id, 'update');

        return $this->success(VehicleResource::make($this->transport->updateVehicle($school, $vehicle, $request->validated()))->resolve($request));
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $school = $this->school($request);
        $this->transport->deleteVehicle($school, $this->workspace->vehicle($school, $id, 'delete'));

        return $this->successMessage('Vehicle deleted.');
    }

    public function drivers(Request $request): JsonResponse
    {
        $school = $this->school($request);
        $query = TransportDriver::query()->where('school_id', $school->getKey())->orderBy('name');
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return $this->paginatedResponse($query->paginate($this->apiPerPage($request)), fn (TransportDriver $driver): array => TransportDriverResource::make($driver)->resolve($request));
    }

    public function storeDriver(DriverRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['user_id'] = $data['user_id'] ?? null;

        return $this->created(TransportDriverResource::make($this->transport->createDriver($request->school(), $data))->resolve($request));
    }

    public function updateDriver(DriverRequest $request, int $id): JsonResponse
    {
        $school = $request->school();
        $data = $request->validated();
        $data['user_id'] = $data['user_id'] ?? null;

        return $this->success(TransportDriverResource::make($this->transport->updateDriver($school, $this->workspace->driver($school, $id, 'update'), $data))->resolve($request));
    }

    public function destroyDriver(Request $request, int $id): JsonResponse
    {
        $school = $this->school($request);
        $this->transport->deleteDriver($school, $this->workspace->driver($school, $id, 'delete'));

        return $this->successMessage('Driver deleted.');
    }
}

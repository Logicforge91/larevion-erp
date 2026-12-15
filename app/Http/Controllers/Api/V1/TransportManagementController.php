<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\RespondsWithApi;
use App\Http\Controllers\Controller;
use App\Models\RouteStop;
use App\Models\School;
use App\Models\StudentTransportAllocation;
use App\Models\TransportDriver;
use App\Models\TransportRoute;
use App\Models\Vehicle;
use App\Models\VehicleMaintenance;
use App\Services\TransportService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TransportManagementController extends Controller
{
    use RespondsWithApi;

    public function __construct(private readonly TransportService $transport) {}

    public function dashboard(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        return response()->json(['data' => $this->transport->dashboardStats($school)]);
    }

    public function vehicles(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = Vehicle::query()->where('school_id', $school->getKey())->orderBy('registration_number');
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('search')) {
            $query->where('registration_number', 'like', '%'.$request->string('search')->toString().'%');
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeVehicle(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->vehicleRules($school));

        return response()->json(['data' => $this->transport->createVehicle($school, $data)], 201);
    }

    public function updateVehicle(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->vehicleRules($school, updating: true));

        return response()->json(['data' => $this->transport->updateVehicle($school, $this->vehicleForSchool($school, $id), $data)]);
    }

    public function destroyVehicle(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->transport->deleteVehicle($school, $this->vehicleForSchool($school, $id));

        return response()->json(['message' => 'Vehicle deleted.']);
    }

    public function drivers(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = TransportDriver::query()->where('school_id', $school->getKey())->orderBy('name');
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeDriver(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->driverRules($school));

        return response()->json(['data' => $this->transport->createDriver($school, $data)], 201);
    }

    public function updateDriver(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->driverRules($school, updating: true));

        return response()->json(['data' => $this->transport->updateDriver($school, $this->driverForSchool($school, $id), $data)]);
    }

    public function destroyDriver(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->transport->deleteDriver($school, $this->driverForSchool($school, $id));

        return response()->json(['message' => 'Driver deleted.']);
    }

    public function routes(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = TransportRoute::query()->where('school_id', $school->getKey())
            ->with(['vehicle', 'driver', 'stops'])
            ->withCount('activeAllocations')
            ->orderBy('name');
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeRoute(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->routeRules($school));

        return response()->json(['data' => $this->transport->createRoute($school, $data)->load(['vehicle', 'driver', 'stops'])], 201);
    }

    public function updateRoute(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->routeRules($school, updating: true));

        return response()->json(['data' => $this->transport->updateRoute($school, $this->routeForSchool($school, $id), $data)->load(['vehicle', 'driver', 'stops'])]);
    }

    public function assignRoute(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'vehicle_id' => ['nullable', 'integer', Rule::exists('vehicles', 'id')->where('school_id', $school->getKey())],
            'driver_id' => ['nullable', 'integer', Rule::exists('transport_drivers', 'id')->where('school_id', $school->getKey())],
        ]);

        $route = $this->transport->assignRouteResources($school, $this->routeForSchool($school, $id), $data['vehicle_id'] ?? null, $data['driver_id'] ?? null);

        return response()->json(['data' => $route->load(['vehicle', 'driver'])]);
    }

    public function destroyRoute(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->transport->deleteRoute($school, $this->routeForSchool($school, $id));

        return response()->json(['message' => 'Route deleted.']);
    }

    public function stops(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $route = $this->routeForSchool($school, $id);

        return $this->paginatedQuery(
            $route->stops(),
            $request,
            ['search' => ['name'], 'sortable' => ['sequence', 'name'], 'default_sort' => 'sequence'],
            null,
            $this->lookupPerPage($request),
        );
    }

    public function storeStop(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $route = $this->routeForSchool($school, $id);
        $data = $request->validate($this->stopRules());

        return response()->json(['data' => $this->transport->createStop($school, $route, $data)], 201);
    }

    public function updateStop(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $stop = $this->stopForSchool($school, $id);
        $data = $request->validate($this->stopRules(updating: true));

        return response()->json(['data' => $this->transport->updateStop($school, $stop, $data)]);
    }

    public function destroyStop(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->transport->deleteStop($school, $this->stopForSchool($school, $id));

        return response()->json(['message' => 'Stop deleted.']);
    }

    public function allocations(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = StudentTransportAllocation::query()->where('school_id', $school->getKey())
            ->with(['student', 'transportRoute.vehicle', 'routeStop'])
            ->orderByDesc('created_at');
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('transport_route_id')) {
            $query->where('transport_route_id', $request->integer('transport_route_id'));
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeAllocation(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->allocationRules($school));

        return response()->json(['data' => $this->transport->allocateStudent($school, $data)->load(['student', 'transportRoute', 'routeStop'])], 201);
    }

    public function updateAllocation(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $allocation = StudentTransportAllocation::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $data = $request->validate($this->allocationRules($school, updating: true));

        return response()->json(['data' => $this->transport->updateAllocation($school, $allocation, $data)->load(['student', 'transportRoute', 'routeStop'])]);
    }

    public function cancelAllocation(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $allocation = StudentTransportAllocation::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->transport->cancelAllocation($school, $allocation)]);
    }

    public function tracking(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $routes = TransportRoute::query()->where('school_id', $school->getKey())
            ->where('status', TransportRoute::STATUS_ACTIVE)
            ->with(['vehicle', 'driver', 'stops'])
            ->withCount('activeAllocations')
            ->orderBy('name')
            ->get()
            ->map(fn (TransportRoute $route): array => [
                'route' => $route,
                'gps_device_id' => $route->vehicle?->gps_device_id,
                'tracking_available' => filled($route->vehicle?->gps_device_id),
            ]);

        return response()->json(['data' => $routes]);
    }

    public function maintenance(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = VehicleMaintenance::query()->where('school_id', $school->getKey())->with('vehicle')->orderByDesc('serviced_on');
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('vehicle_id')) {
            $query->where('vehicle_id', $request->integer('vehicle_id'));
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeMaintenance(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->maintenanceRules($school));
        $vehicle = $this->vehicleForSchool($school, (int) $data['vehicle_id']);
        unset($data['vehicle_id']);

        return response()->json(['data' => $this->transport->createMaintenance($school, $vehicle, $data)->load('vehicle')], 201);
    }

    public function updateMaintenance(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $record = VehicleMaintenance::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $data = $request->validate($this->maintenanceRules($school, updating: true));
        unset($data['vehicle_id']);

        return response()->json(['data' => $this->transport->updateMaintenance($school, $record, $data)->load('vehicle')]);
    }

    /**
     * @return array<string, mixed>
     */
    private function vehicleRules(School $school, bool $updating = false): array
    {
        $required = $updating ? 'sometimes' : 'required';

        return [
            'registration_number' => [$required, 'string', 'max:30', Rule::unique('vehicles', 'registration_number')->where('school_id', $school->getKey())->ignore($updating ? request()->route('id') : null)],
            'type' => ['nullable', 'string', 'max:40'],
            'make' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:200'],
            'fuel_type' => ['nullable', 'string', 'max:20'],
            'status' => ['sometimes', 'string', Rule::in(Vehicle::STATUSES)],
            'insurance_expiry' => ['nullable', 'date'],
            'fitness_expiry' => ['nullable', 'date'],
            'odometer_km' => ['nullable', 'integer', 'min:0'],
            'gps_device_id' => ['nullable', 'string', 'max:80'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function driverRules(School $school, bool $updating = false): array
    {
        $required = $updating ? 'sometimes' : 'required';

        return [
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())],
            'name' => [$required, 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'license_number' => ['nullable', 'string', 'max:60', Rule::unique('transport_drivers', 'license_number')->where('school_id', $school->getKey())->ignore($updating ? request()->route('id') : null)],
            'license_expiry' => ['nullable', 'date'],
            'status' => ['sometimes', 'string', Rule::in(TransportDriver::STATUSES)],
            'notes' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function routeRules(School $school, bool $updating = false): array
    {
        $required = $updating ? 'sometimes' : 'required';

        return [
            'name' => [$required, 'string', 'max:255'],
            'code' => [$required, 'string', 'max:30', Rule::unique('transport_routes', 'code')->where('school_id', $school->getKey())->ignore($updating ? request()->route('id') : null)],
            'vehicle_id' => ['nullable', 'integer', Rule::exists('vehicles', 'id')->where('school_id', $school->getKey())],
            'driver_id' => ['nullable', 'integer', Rule::exists('transport_drivers', 'id')->where('school_id', $school->getKey())],
            'start_point' => ['nullable', 'string', 'max:255'],
            'end_point' => ['nullable', 'string', 'max:255'],
            'distance_km' => ['nullable', 'numeric', 'min:0'],
            'estimated_minutes' => ['nullable', 'integer', 'min:0'],
            'status' => ['sometimes', 'string', Rule::in(TransportRoute::STATUSES)],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function stopRules(bool $updating = false): array
    {
        $required = $updating ? 'sometimes' : 'required';

        return [
            'name' => [$required, 'string', 'max:255'],
            'sequence' => ['sometimes', 'integer', 'min:1'],
            'pickup_time' => ['nullable', 'date_format:H:i:s,H:i'],
            'drop_time' => ['nullable', 'date_format:H:i:s,H:i'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'distance_km' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function allocationRules(School $school, bool $updating = false): array
    {
        $required = $updating ? 'sometimes' : 'required';

        return [
            'student_id' => [$required, 'integer', Rule::exists('students', 'id')->where('school_id', $school->getKey())],
            'transport_route_id' => [$required, 'integer', Rule::exists('transport_routes', 'id')->where('school_id', $school->getKey())],
            'route_stop_id' => ['nullable', 'integer', Rule::exists('route_stops', 'id')->where('school_id', $school->getKey())],
            'status' => ['sometimes', 'string', Rule::in(StudentTransportAllocation::STATUSES)],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'pickup_address' => ['nullable', 'string', 'max:255'],
            'drop_address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function maintenanceRules(School $school, bool $updating = false): array
    {
        $required = $updating ? 'sometimes' : 'required';

        return [
            'vehicle_id' => [$required, 'integer', Rule::exists('vehicles', 'id')->where('school_id', $school->getKey())],
            'type' => ['sometimes', 'string', Rule::in(VehicleMaintenance::TYPES)],
            'title' => [$required, 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'vendor' => ['nullable', 'string', 'max:255'],
            'odometer_km' => ['nullable', 'integer', 'min:0'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'serviced_on' => ['nullable', 'date'],
            'next_due_on' => ['nullable', 'date'],
            'status' => ['sometimes', 'string', Rule::in(VehicleMaintenance::STATUSES)],
        ];
    }

    private function school(Request $request, TenantContext $context): School
    {
        $tenant = $context->get();
        abort_unless($tenant, 404, 'Tenant context is required.');

        if ($request->user()?->school_id) {
            return $tenant->schools()->whereKey($request->user()->school_id)->firstOrFail();
        }
        abort_unless($tenant->schools()->count() === 1, 409, 'This user must have a school assigned to manage transport.');

        return $tenant->schools()->firstOrFail();
    }

    private function vehicleForSchool(School $school, int $id): Vehicle
    {
        return Vehicle::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
    }

    private function driverForSchool(School $school, int $id): TransportDriver
    {
        return TransportDriver::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
    }

    private function routeForSchool(School $school, int $id): TransportRoute
    {
        return TransportRoute::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
    }

    private function stopForSchool(School $school, int $id): RouteStop
    {
        return RouteStop::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
    }

    private function perPage(Request $request): int
    {
        return $this->apiPerPage($request);
    }
}

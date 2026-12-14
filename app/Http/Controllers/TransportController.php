<?php

namespace App\Http\Controllers;

use App\Models\RouteStop;
use App\Models\School;
use App\Models\StudentTransportAllocation;
use App\Models\TransportDriver;
use App\Models\TransportRoute;
use App\Models\Vehicle;
use App\Models\VehicleMaintenance;
use App\Services\TransportService;
use App\Support\SchoolWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TransportController extends Controller
{
    public function __construct(
        private readonly TransportService $transport,
        private readonly SchoolWorkspace $workspace,
    ) {}

    public function storeVehicle(Request $request): RedirectResponse
    {
        $school = $this->school();
        $this->transport->createVehicle($school, $request->validate($this->vehicleRules($school)));

        return back()->with('status', 'Vehicle added.');
    }

    public function updateVehicle(Request $request, int $vehicle): RedirectResponse
    {
        $school = $this->school();
        $this->transport->updateVehicle($school, $this->vehicleForSchool($school, $vehicle), $request->validate($this->vehicleRules($school, updating: true)));

        return back()->with('status', 'Vehicle updated.');
    }

    public function destroyVehicle(int $vehicle): RedirectResponse
    {
        $school = $this->school();
        $this->transport->deleteVehicle($school, $this->vehicleForSchool($school, $vehicle));

        return back()->with('status', 'Vehicle deleted.');
    }

    public function storeDriver(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->driverRules($school));
        $data['user_id'] = $data['user_id'] ?? null;
        $this->transport->createDriver($school, $data);

        return back()->with('status', 'Driver added.');
    }

    public function updateDriver(Request $request, int $driver): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->driverRules($school, updating: true));
        $data['user_id'] = $data['user_id'] ?? null;
        $this->transport->updateDriver($school, $this->driverForSchool($school, $driver), $data);

        return back()->with('status', 'Driver updated.');
    }

    public function destroyDriver(int $driver): RedirectResponse
    {
        $school = $this->school();
        $this->transport->deleteDriver($school, $this->driverForSchool($school, $driver));

        return back()->with('status', 'Driver deleted.');
    }

    public function storeRoute(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $this->normalizeNullable($request->validate($this->routeRules($school)));
        $this->transport->createRoute($school, $data);

        return back()->with('status', 'Route created.');
    }

    public function updateRoute(Request $request, int $route): RedirectResponse
    {
        $school = $this->school();
        $model = $this->routeForSchool($school, $route);
        $data = $request->validate($this->routeRules($school, updating: true));
        $this->transport->updateRoute($school, $model, $data);

        return back()->with('status', 'Route updated.');
    }

    public function assignRoute(Request $request, int $route): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'vehicle_id' => ['nullable', 'integer', Rule::exists('vehicles', 'id')->where('school_id', $school->getKey())],
            'driver_id' => ['nullable', 'integer', Rule::exists('transport_drivers', 'id')->where('school_id', $school->getKey())],
        ]);
        $this->transport->assignRouteResources($school, $this->routeForSchool($school, $route), $data['vehicle_id'] ?? null, $data['driver_id'] ?? null);

        return back()->with('status', 'Vehicle and driver assigned.');
    }

    public function destroyRoute(int $route): RedirectResponse
    {
        $school = $this->school();
        $this->transport->deleteRoute($school, $this->routeForSchool($school, $route));

        return back()->with('status', 'Route deleted.');
    }

    public function storeStop(Request $request, int $route): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->stopRules());
        $this->transport->createStop($school, $this->routeForSchool($school, $route), $data);

        return back()->with('status', 'Stop added to route.');
    }

    public function updateStop(Request $request, int $stop): RedirectResponse
    {
        $school = $this->school();
        $model = RouteStop::query()->where('school_id', $school->getKey())->whereKey($stop)->firstOrFail();
        $this->transport->updateStop($school, $model, $request->validate($this->stopRules(updating: true)));

        return back()->with('status', 'Stop updated.');
    }

    public function destroyStop(int $stop): RedirectResponse
    {
        $school = $this->school();
        $model = RouteStop::query()->where('school_id', $school->getKey())->whereKey($stop)->firstOrFail();
        $this->transport->deleteStop($school, $model);

        return back()->with('status', 'Stop deleted.');
    }

    public function storeAllocation(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $this->normalizeNullable($request->validate($this->allocationRules($school)));
        $this->transport->allocateStudent($school, $data);

        return back()->with('status', 'Student allocated to route.');
    }

    public function updateAllocation(Request $request, int $allocation): RedirectResponse
    {
        $school = $this->school();
        $model = StudentTransportAllocation::query()->where('school_id', $school->getKey())->whereKey($allocation)->firstOrFail();
        $data = $request->validate($this->allocationRules($school, updating: true));
        $this->transport->updateAllocation($school, $model, $data);

        return back()->with('status', 'Allocation updated.');
    }

    public function cancelAllocation(int $allocation): RedirectResponse
    {
        $school = $this->school();
        $model = StudentTransportAllocation::query()->where('school_id', $school->getKey())->whereKey($allocation)->firstOrFail();
        $this->transport->cancelAllocation($school, $model);

        return back()->with('status', 'Allocation cancelled.');
    }

    public function storeMaintenance(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->maintenanceRules($school));
        $vehicle = $this->vehicleForSchool($school, (int) $data['vehicle_id']);
        unset($data['vehicle_id']);
        $this->transport->createMaintenance($school, $vehicle, $data);

        return back()->with('status', 'Maintenance record added.');
    }

    public function updateMaintenance(Request $request, int $maintenance): RedirectResponse
    {
        $school = $this->school();
        $model = VehicleMaintenance::query()->where('school_id', $school->getKey())->whereKey($maintenance)->firstOrFail();
        $data = $request->validate($this->maintenanceRules($school, updating: true));
        unset($data['vehicle_id']);
        $this->transport->updateMaintenance($school, $model, $data);

        return back()->with('status', 'Maintenance record updated.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeNullable(array $data): array
    {
        foreach (['vehicle_id', 'driver_id', 'route_stop_id'] as $key) {
            if (array_key_exists($key, $data) && ($data[$key] === '' || $data[$key] === null)) {
                $data[$key] = null;
            }
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function vehicleRules(School $school, bool $updating = false): array
    {
        $required = $updating ? 'sometimes' : 'required';

        return [
            'registration_number' => [$required, 'string', 'max:30', Rule::unique('vehicles', 'registration_number')->where('school_id', $school->getKey())->ignore($updating ? request()->route('vehicle') : null)],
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
            'license_number' => ['nullable', 'string', 'max:60', Rule::unique('transport_drivers', 'license_number')->where('school_id', $school->getKey())->ignore($updating ? request()->route('driver') : null)],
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
            'code' => [$required, 'string', 'max:30', Rule::unique('transport_routes', 'code')->where('school_id', $school->getKey())->ignore($updating ? request()->route('route') : null)],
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

    private function school(): School
    {
        $school = $this->workspace->current();
        abort_unless($school->exists, 403, 'Select an active school workspace before using transport.');

        return $school;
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
}

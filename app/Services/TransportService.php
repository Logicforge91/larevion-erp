<?php

namespace App\Services;

use App\Models\RouteStop;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentTransportAllocation;
use App\Models\TransportDriver;
use App\Models\TransportRoute;
use App\Models\Vehicle;
use App\Models\VehicleMaintenance;
use App\Services\SchoolAdmin\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransportService
{
    public function __construct(private readonly AuditService $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createVehicle(School $school, array $data): Vehicle
    {
        $vehicle = Vehicle::create($data + ['school_id' => $school->getKey()]);
        $this->audit->record($school, 'transport.vehicle.created', Vehicle::class, $vehicle->getKey(), ['registration_number' => $vehicle->registration_number]);

        return $vehicle;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateVehicle(School $school, Vehicle $vehicle, array $data): Vehicle
    {
        $this->assertSchool($school, $vehicle);
        $vehicle->update($data);
        $this->audit->record($school, 'transport.vehicle.updated', Vehicle::class, $vehicle->getKey());

        return $vehicle->refresh();
    }

    public function deleteVehicle(School $school, Vehicle $vehicle): void
    {
        $this->assertSchool($school, $vehicle);
        $assigned = TransportRoute::query()->where('school_id', $school->getKey())
            ->where('vehicle_id', $vehicle->getKey())->where('status', TransportRoute::STATUS_ACTIVE)->exists();
        abort_if($assigned, 422, 'This vehicle is assigned to an active route and cannot be deleted.');

        $vehicle->delete();
        $this->audit->record($school, 'transport.vehicle.deleted', Vehicle::class, $vehicle->getKey());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createDriver(School $school, array $data): TransportDriver
    {
        $driver = TransportDriver::create($data + ['school_id' => $school->getKey()]);
        $this->audit->record($school, 'transport.driver.created', TransportDriver::class, $driver->getKey(), ['name' => $driver->name]);

        return $driver;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateDriver(School $school, TransportDriver $driver, array $data): TransportDriver
    {
        $this->assertSchool($school, $driver);
        $driver->update($data);
        $this->audit->record($school, 'transport.driver.updated', TransportDriver::class, $driver->getKey());

        return $driver->refresh();
    }

    public function deleteDriver(School $school, TransportDriver $driver): void
    {
        $this->assertSchool($school, $driver);
        $assigned = TransportRoute::query()->where('school_id', $school->getKey())
            ->where('driver_id', $driver->getKey())->where('status', TransportRoute::STATUS_ACTIVE)->exists();
        abort_if($assigned, 422, 'This driver is assigned to an active route and cannot be deleted.');

        $driver->delete();
        $this->audit->record($school, 'transport.driver.deleted', TransportDriver::class, $driver->getKey());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createRoute(School $school, array $data): TransportRoute
    {
        $this->assertAssignable($school, $data);
        $route = TransportRoute::create($data + ['school_id' => $school->getKey()]);
        $this->audit->record($school, 'transport.route.created', TransportRoute::class, $route->getKey(), ['code' => $route->code]);

        return $route;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateRoute(School $school, TransportRoute $route, array $data): TransportRoute
    {
        $this->assertSchool($school, $route);
        $this->assertAssignable($school, $data, $route);
        $route->update($data);
        $this->audit->record($school, 'transport.route.updated', TransportRoute::class, $route->getKey());

        return $route->refresh();
    }

    /**
     * Assign (or unassign with nulls) a vehicle and driver to a route.
     */
    public function assignRouteResources(School $school, TransportRoute $route, ?int $vehicleId, ?int $driverId): TransportRoute
    {
        $this->assertSchool($school, $route);
        $this->assertAssignable($school, array_filter(['vehicle_id' => $vehicleId, 'driver_id' => $driverId], static fn ($v): bool => $v !== null), $route);

        $route->update(['vehicle_id' => $vehicleId, 'driver_id' => $driverId]);
        $this->audit->record($school, 'transport.route.assigned', TransportRoute::class, $route->getKey(), ['vehicle_id' => $vehicleId, 'driver_id' => $driverId]);

        return $route->refresh();
    }

    public function deleteRoute(School $school, TransportRoute $route): void
    {
        $this->assertSchool($school, $route);
        $active = StudentTransportAllocation::query()->where('school_id', $school->getKey())
            ->where('transport_route_id', $route->getKey())->where('status', StudentTransportAllocation::STATUS_ACTIVE)->exists();
        abort_if($active, 422, 'This route has active student allocations and cannot be deleted.');

        $route->delete();
        $this->audit->record($school, 'transport.route.deleted', TransportRoute::class, $route->getKey());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createStop(School $school, TransportRoute $route, array $data): RouteStop
    {
        $this->assertSchool($school, $route);

        $stop = DB::transaction(function () use ($school, $route, $data): RouteStop {
            if (! isset($data['sequence'])) {
                $data['sequence'] = (int) RouteStop::query()
                    ->where('transport_route_id', $route->getKey())
                    ->max('sequence') + 1;
            }
            $stop = RouteStop::create($data + [
                'school_id' => $school->getKey(),
                'transport_route_id' => $route->getKey(),
            ]);
            $this->audit->record($school, 'transport.stop.created', RouteStop::class, $stop->getKey(), ['route_id' => $route->getKey()]);

            return $stop;
        });

        return $stop;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateStop(School $school, RouteStop $stop, array $data): RouteStop
    {
        $this->assertSchool($school, $stop);
        $stop->update($data);
        $this->audit->record($school, 'transport.stop.updated', RouteStop::class, $stop->getKey());

        return $stop->refresh();
    }

    public function deleteStop(School $school, RouteStop $stop): void
    {
        $this->assertSchool($school, $stop);
        $stop->delete();
        $this->audit->record($school, 'transport.stop.deleted', RouteStop::class, $stop->getKey());
    }

    /**
     * Allocate a student to a route (and optionally a stop on that route).
     *
     * @param  array<string, mixed>  $data
     */
    public function allocateStudent(School $school, array $data): StudentTransportAllocation
    {
        $student = Student::query()->where('school_id', $school->getKey())->whereKey($data['student_id'])->first();
        abort_unless($student, 422, 'The selected student does not belong to this school.');

        $route = TransportRoute::query()->where('school_id', $school->getKey())->whereKey($data['transport_route_id'])->first();
        abort_unless($route && $route->status === TransportRoute::STATUS_ACTIVE, 422, 'The selected route is not active in this school.');

        $stopId = $data['route_stop_id'] ?? null;
        if ($stopId) {
            $stop = RouteStop::query()->where('school_id', $school->getKey())
                ->where('transport_route_id', $route->getKey())->whereKey($stopId)->first();
            abort_unless($stop, 422, 'The selected stop does not belong to the selected route.');
        }

        return DB::transaction(function () use ($school, $data, $student, $route): StudentTransportAllocation {
            $lockedRoute = TransportRoute::query()->whereKey($route->getKey())->lockForUpdate()->firstOrFail();

            $duplicate = StudentTransportAllocation::query()
                ->where('school_id', $school->getKey())
                ->where('student_id', $student->getKey())
                ->where('status', StudentTransportAllocation::STATUS_ACTIVE)
                ->exists();
            abort_if($duplicate, 422, 'This student already has an active transport allocation.');

            $this->assertCapacity($school, $lockedRoute);

            $allocation = StudentTransportAllocation::create($data + [
                'school_id' => $school->getKey(),
                'status' => $data['status'] ?? StudentTransportAllocation::STATUS_ACTIVE,
            ]);
            $this->audit->record($school, 'transport.allocation.created', StudentTransportAllocation::class, $allocation->getKey(), [
                'student_id' => $student->getKey(), 'transport_route_id' => $lockedRoute->getKey(),
            ]);

            return $allocation;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateAllocation(School $school, StudentTransportAllocation $allocation, array $data): StudentTransportAllocation
    {
        $this->assertSchool($school, $allocation);

        if (isset($data['route_stop_id']) && $data['route_stop_id']) {
            $routeId = $data['transport_route_id'] ?? $allocation->transport_route_id;
            $stop = RouteStop::query()->where('school_id', $school->getKey())
                ->where('transport_route_id', $routeId)->whereKey($data['route_stop_id'])->first();
            abort_unless($stop, 422, 'The selected stop does not belong to the selected route.');
        }

        if (($data['status'] ?? $allocation->status) === StudentTransportAllocation::STATUS_ACTIVE && $allocation->status !== StudentTransportAllocation::STATUS_ACTIVE) {
            $route = TransportRoute::query()->whereKey($allocation->getKey() ? $allocation->transport_route_id : null)->first();
            if ($route) {
                $this->assertCapacity($school, $route, $allocation);
            }
        }

        $allocation->update($data);
        $this->audit->record($school, 'transport.allocation.updated', StudentTransportAllocation::class, $allocation->getKey());

        return $allocation->refresh();
    }

    public function cancelAllocation(School $school, StudentTransportAllocation $allocation): StudentTransportAllocation
    {
        $this->assertSchool($school, $allocation);
        $allocation->update(['status' => StudentTransportAllocation::STATUS_CANCELLED, 'ends_on' => now()->toDateString()]);
        $this->audit->record($school, 'transport.allocation.cancelled', StudentTransportAllocation::class, $allocation->getKey());

        return $allocation->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createMaintenance(School $school, Vehicle $vehicle, array $data): VehicleMaintenance
    {
        $this->assertSchool($school, $vehicle);

        return DB::transaction(function () use ($school, $vehicle, $data): VehicleMaintenance {
            $record = VehicleMaintenance::create($data + [
                'school_id' => $school->getKey(),
                'vehicle_id' => $vehicle->getKey(),
            ]);
            if (isset($data['odometer_km']) && (int) $data['odometer_km'] > (int) $vehicle->odometer_km) {
                $vehicle->update(['odometer_km' => (int) $data['odometer_km']]);
            }
            $this->audit->record($school, 'transport.maintenance.created', VehicleMaintenance::class, $record->getKey(), ['vehicle_id' => $vehicle->getKey()]);

            return $record;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateMaintenance(School $school, VehicleMaintenance $record, array $data): VehicleMaintenance
    {
        $this->assertSchool($school, $record);

        return DB::transaction(function () use ($school, $record, $data): VehicleMaintenance {
            $record->update($data);
            if (($data['status'] ?? null) === VehicleMaintenance::STATUS_COMPLETED && $record->vehicle) {
                $record->vehicle->update(['status' => Vehicle::STATUS_ACTIVE]);
            }
            $this->audit->record($school, 'transport.maintenance.updated', VehicleMaintenance::class, $record->getKey());

            return $record->refresh();
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboardStats(School $school): array
    {
        $soon = now()->addDays(30);

        return [
            'vehicles' => Vehicle::query()->where('school_id', $school->getKey())->where('is_active', true)->count(),
            'vehicles_in_maintenance' => Vehicle::query()->where('school_id', $school->getKey())->where('status', Vehicle::STATUS_MAINTENANCE)->count(),
            'drivers_active' => TransportDriver::query()->where('school_id', $school->getKey())->where('status', TransportDriver::STATUS_ACTIVE)->count(),
            'drivers_license_expiring' => TransportDriver::query()->where('school_id', $school->getKey())
                ->whereNotNull('license_expiry')->whereBetween('license_expiry', [now(), $soon])->count(),
            'routes_active' => TransportRoute::query()->where('school_id', $school->getKey())->where('status', TransportRoute::STATUS_ACTIVE)->count(),
            'students_allocated' => StudentTransportAllocation::query()->where('school_id', $school->getKey())->where('status', StudentTransportAllocation::STATUS_ACTIVE)->count(),
            'insurance_expiring' => Vehicle::query()->where('school_id', $school->getKey())
                ->whereNotNull('insurance_expiry')->whereBetween('insurance_expiry', [now(), $soon])->count(),
            'maintenance_due' => VehicleMaintenance::query()->where('school_id', $school->getKey())
                ->where('status', VehicleMaintenance::STATUS_SCHEDULED)
                ->whereNotNull('next_due_on')->where('next_due_on', '<=', $soon)->count(),
        ];
    }

    /**
     * Validate vehicle/driver assignments belong to the school and are usable.
     *
     * @param  array<string, mixed>  $data
     */
    private function assertAssignable(School $school, array $data, ?TransportRoute $route = null): void
    {
        if (! empty($data['vehicle_id'])) {
            $vehicle = Vehicle::query()->where('school_id', $school->getKey())->whereKey($data['vehicle_id'])->first();
            abort_unless($vehicle && $vehicle->is_active && $vehicle->status !== Vehicle::STATUS_RETIRED, 422, 'The selected vehicle is not available in this school.');

            $other = TransportRoute::query()->where('school_id', $school->getKey())
                ->where('vehicle_id', $vehicle->getKey())->where('status', TransportRoute::STATUS_ACTIVE)
                ->when($route, fn ($q) => $q->whereKeyNot($route->getKey()))->exists();
            abort_if($other, 422, 'This vehicle is already assigned to another active route.');
        }

        if (! empty($data['driver_id'])) {
            $driver = TransportDriver::query()->where('school_id', $school->getKey())->whereKey($data['driver_id'])->first();
            abort_unless($driver && $driver->status === TransportDriver::STATUS_ACTIVE, 422, 'The selected driver is not active in this school.');
            abort_if($driver->licenseExpired(), 422, 'The selected driver licence has expired.');

            $other = TransportRoute::query()->where('school_id', $school->getKey())
                ->where('driver_id', $driver->getKey())->where('status', TransportRoute::STATUS_ACTIVE)
                ->when($route, fn ($q) => $q->whereKeyNot($route->getKey()))->exists();
            abort_if($other, 422, 'This driver is already assigned to another active route.');
        }
    }

    private function assertCapacity(School $school, TransportRoute $route, ?StudentTransportAllocation $except = null): void
    {
        $vehicle = $route->vehicle_id ? Vehicle::query()->whereKey($route->vehicle_id)->first() : null;
        if (! $vehicle || ! $vehicle->capacity) {
            return;
        }

        $count = StudentTransportAllocation::query()->where('school_id', $school->getKey())
            ->where('transport_route_id', $route->getKey())->where('status', StudentTransportAllocation::STATUS_ACTIVE)
            ->when($except, fn ($q) => $q->whereKeyNot($except->getKey()))->count();
        abort_if($count >= (int) $vehicle->capacity, 422, 'This vehicle is at capacity for the selected route.');
    }

    private function assertSchool(School $school, object $model): void
    {
        abort_unless((int) $model->school_id === (int) $school->getKey(), 404);
    }

    /**
     * @throws ValidationException
     */
    public function validateRouteStopInput(int $routeId, ?int $stopId): void
    {
        if ($stopId && $stopId <= 0) {
            throw ValidationException::withMessages(['route_stop_id' => 'Select a valid stop.']);
        }
        if ($routeId <= 0) {
            throw ValidationException::withMessages(['transport_route_id' => 'Select a valid route.']);
        }
    }
}

<?php

namespace App\Services;

use App\Models\RouteStop;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentTransportAllocation;
use App\Models\TransportRoute;
use App\Models\Vehicle;
use App\Services\SchoolAdmin\AuditService;
use Illuminate\Support\Facades\DB;

class TransportAllocationService
{
    public function __construct(private readonly AuditService $audit) {}

    /**
     * Allocate a student to a route and optionally a stop on that route.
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
            $route = TransportRoute::query()->whereKey($allocation->transport_route_id)->first();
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
}

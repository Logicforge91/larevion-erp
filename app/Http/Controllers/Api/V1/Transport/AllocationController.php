<?php

namespace App\Http\Controllers\Api\V1\Transport;

use App\Http\Requests\Transport\AllocationRequest;
use App\Http\Resources\StudentTransportAllocationResource;
use App\Models\StudentTransportAllocation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AllocationController extends TransportController
{
    public function index(Request $request): JsonResponse
    {
        $school = $this->school($request);
        $query = StudentTransportAllocation::query()->where('school_id', $school->getKey())
            ->with(['student', 'transportRoute.vehicle', 'routeStop'])
            ->orderByDesc('created_at');
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('transport_route_id')) {
            $query->where('transport_route_id', $request->integer('transport_route_id'));
        }

        return $this->paginatedResponse($query->paginate($this->apiPerPage($request)), fn (StudentTransportAllocation $allocation): array => StudentTransportAllocationResource::make($allocation)->resolve($request));
    }

    public function store(AllocationRequest $request): JsonResponse
    {
        $allocation = $this->transport->allocateStudent($request->school(), $request->validated())->load(['student', 'transportRoute', 'routeStop']);

        return $this->created(StudentTransportAllocationResource::make($allocation)->resolve($request));
    }

    public function update(AllocationRequest $request, int $id): JsonResponse
    {
        $school = $request->school();
        $allocation = $this->transport->updateAllocation($school, $this->workspace->allocation($school, $id, 'update'), $request->validated())->load(['student', 'transportRoute', 'routeStop']);

        return $this->success(StudentTransportAllocationResource::make($allocation)->resolve($request));
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        $school = $this->school($request);

        return $this->success(StudentTransportAllocationResource::make($this->transport->cancelAllocation($school, $this->workspace->allocation($school, $id, 'update')))->resolve($request));
    }
}

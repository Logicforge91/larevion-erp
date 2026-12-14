<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Hostel;

use App\Domain\Hostel\Entities\HostelAllocation;
use App\Domain\Hostel\Repositories\HostelAllocationRepository;
use App\Domain\Hostel\ValueObjects\AllocationStatus;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentHostelAllocationRepository extends EloquentRepository implements HostelAllocationRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\HostelAllocation::class);
    }

    public function findById(string $id): ?HostelAllocation
    {
        $model = $this->modelClass::find($id);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(string $id): HostelAllocation
    {
        $model = $this->modelClass::find($id);
        if (! $model) {
            throw new EntityNotFoundException(HostelAllocation::class, $id);
        }

        return $this->toEntity($model);
    }

    public function findByStudent(string $studentId): ?HostelAllocation
    {
        $model = $this->modelClass::where('student_id', $studentId)
            ->where('status', AllocationStatus::ACTIVE)
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    /**
     * @return HostelAllocation[]
     */
    public function findByHostel(string $hostelId): array
    {
        return $this->modelClass::where('hostel_id', $hostelId)
            ->orderBy('student_name')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return HostelAllocation[]
     */
    public function findByRoom(string $roomId): array
    {
        return $this->modelClass::where('room_id', $roomId)
            ->orderBy('bed_number')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return HostelAllocation[]
     */
    public function findByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->orderBy('student_name')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return HostelAllocation[]
     */
    public function findByStatus(string $tenantId, AllocationStatus $status): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('status', $status->value)
            ->orderBy('student_name')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return HostelAllocation[]
     */
    public function findActiveByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('status', AllocationStatus::ACTIVE)
            ->orderBy('student_name')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var HostelAllocation $entity */
        $model = $this->modelClass::find($entity->id) ?? new $this->modelClass;
        $model->id = $entity->id;
        $model->tenant_id = $entity->tenant_id;
        $model->student_id = $entity->student_id;
        $model->student_name = $entity->student_name;
        $model->hostel_id = $entity->hostel_id;
        $model->hostel_name = $entity->hostel_name;
        $model->room_id = $entity->room_id;
        $model->room_number = $entity->room_number;
        $model->bed_number = $entity->bed_number;
        $model->status = $entity->status->value;
        $model->allocation_start_date = $entity->allocation_start_date;
        $model->allocation_end_date = $entity->allocation_end_date;
        $model->monthly_charge = $entity->monthly_charge;
        $model->security_deposit = $entity->security_deposit;
        $model->total_paid = $entity->total_paid;
        $model->guardian_contacts = $entity->guardian_contacts;
        $model->medical_notes = $entity->medical_notes;
        $model->documents = $entity->documents;

        return $model;
    }

    protected function toEntity(Model $model): HostelAllocation
    {
        $allocation = new HostelAllocation([
            'id' => $model->id,
            'tenant_id' => $model->tenant_id,
            'student_id' => $model->student_id,
            'student_name' => $model->student_name,
            'hostel_id' => $model->hostel_id,
            'hostel_name' => $model->hostel_name,
            'room_id' => $model->room_id,
            'room_number' => $model->room_number,
            'bed_number' => $model->bed_number,
            'status' => new AllocationStatus($model->status),
            'allocation_start_date' => $model->allocation_start_date,
            'allocation_end_date' => $model->allocation_end_date,
            'monthly_charge' => $model->monthly_charge,
            'security_deposit' => $model->security_deposit,
            'total_paid' => $model->total_paid,
            'guardian_contacts' => $model->guardian_contacts ?? [],
            'medical_notes' => $model->medical_notes,
            'documents' => $model->documents ?? [],
        ]);
        $allocation->setRawAttributes($model->getAttributes(), true);

        return $allocation;
    }
}

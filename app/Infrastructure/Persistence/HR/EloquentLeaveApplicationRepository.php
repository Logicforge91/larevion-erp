<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\HR;

use App\Domain\HR\LeaveApplication;
use App\Domain\HR\Repositories\LeaveApplicationRepository;
use App\Domain\HR\ValueObjects\LeaveApplicationId;
use App\Domain\HR\ValueObjects\LeaveStatus;
use App\Domain\HR\ValueObjects\LeaveType;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentLeaveApplicationRepository extends EloquentRepository implements LeaveApplicationRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\LeaveApplication::class);
    }

    public function findById(LeaveApplicationId $id): ?LeaveApplication
    {
        $model = $this->modelClass::find($id->value);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(LeaveApplicationId $id): LeaveApplication
    {
        $model = $this->modelClass::find($id->value);

        if (! $model) {
            throw new EntityNotFoundException(LeaveApplication::class, $id->value);
        }

        return $this->toEntity($model);
    }

    /**
     * @return LeaveApplication[]
     */
    public function findByEmployee(string $employeeId): array
    {
        return $this->modelClass::where('employee_id', $employeeId)
            ->orderBy('start_date', 'desc')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return LeaveApplication[]
     */
    public function findByStatus(string $tenantId, LeaveStatus $status): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('status', $status->value)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return LeaveApplication[]
     */
    public function findByDateRange(string $tenantId, \DateTimeInterface $startDate, \DateTimeInterface $endDate): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->whereBetween('start_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return LeaveApplication[]
     */
    public function findAllByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->orderBy('start_date', 'desc')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var LeaveApplication $entity */
        $model = $this->modelClass::find($entity->id->value) ?? new $this->modelClass;
        $model->id = $entity->id->value;
        $model->tenant_id = $entity->tenant_id;
        $model->employee_id = $entity->employee_id;
        $model->leave_type = $entity->leave_type->value;
        $model->start_date = $entity->start_date;
        $model->end_date = $entity->end_date;
        $model->total_days = $entity->total_days;
        $model->status = $entity->status->value;
        $model->reason = $entity->reason;
        $model->approved_by = $entity->approved_by;
        $model->approved_at = $entity->approved_at;
        $model->rejection_reason = $entity->rejection_reason;

        return $model;
    }

    protected function toEntity(Model $model): LeaveApplication
    {
        $leave = new LeaveApplication([
            'id' => new LeaveApplicationId($model->id),
            'tenant_id' => $model->tenant_id,
            'employee_id' => $model->employee_id,
            'leave_type' => new LeaveType($model->leave_type),
            'start_date' => $model->start_date,
            'end_date' => $model->end_date,
            'total_days' => $model->total_days,
            'status' => new LeaveStatus($model->status),
            'reason' => $model->reason,
            'approved_by' => $model->approved_by,
            'approved_at' => $model->approved_at,
            'rejection_reason' => $model->rejection_reason,
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ]);

        $leave->setRawAttributes($model->getAttributes(), true);

        return $leave;
    }
}

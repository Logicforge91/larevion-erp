<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Attendance;

use App\Domain\Attendance\AttendancePolicy;
use App\Domain\Attendance\Repositories\AttendancePolicyRepository;
use App\Domain\Attendance\ValueObjects\AttendancePolicyId;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentAttendancePolicyRepository extends EloquentRepository implements AttendancePolicyRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\AttendancePolicy::class);
    }

    public function findById(AttendancePolicyId $id): ?AttendancePolicy
    {
        $model = $this->modelClass::find($id->value);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(AttendancePolicyId $id): AttendancePolicy
    {
        $model = $this->modelClass::find($id->value);

        if (! $model) {
            throw new EntityNotFoundException(AttendancePolicy::class, $id->value);
        }

        return $this->toEntity($model);
    }

    /**
     * @return AttendancePolicy[]
     */
    public function findByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    public function findActiveByTenant(string $tenantId): ?AttendancePolicy
    {
        $model = $this->modelClass::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var AttendancePolicy $entity */
        $model = $this->modelClass::find($entity->id->value) ?? new $this->modelClass;
        $model->id = $entity->id->value;
        $model->tenant_id = $entity->tenant_id;
        $model->name = $entity->name;
        $model->description = $entity->description;
        $model->minimum_attendance_percentage = $entity->minimum_attendance_percentage;
        $model->late_threshold_minutes = $entity->late_threshold_minutes;
        $model->half_day_threshold_minutes = $entity->half_day_threshold_minutes;
        $model->auto_mark_absent = $entity->auto_mark_absent;
        $model->rules = $entity->rules;
        $model->is_active = $entity->is_active;

        return $model;
    }

    protected function toEntity(Model $model): AttendancePolicy
    {
        $policy = new AttendancePolicy([
            'id' => new AttendancePolicyId($model->id),
            'tenant_id' => $model->tenant_id,
            'name' => $model->name,
            'description' => $model->description,
            'minimum_attendance_percentage' => $model->minimum_attendance_percentage,
            'late_threshold_minutes' => $model->late_threshold_minutes,
            'half_day_threshold_minutes' => $model->half_day_threshold_minutes,
            'auto_mark_absent' => $model->auto_mark_absent,
            'rules' => $model->rules ?? [],
            'is_active' => $model->is_active,
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ]);

        $policy->setRawAttributes($model->getAttributes(), true);

        return $policy;
    }
}

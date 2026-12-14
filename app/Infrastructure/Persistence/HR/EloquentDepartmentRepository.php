<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\HR;

use App\Domain\HR\Department;
use App\Domain\HR\Repositories\DepartmentRepository;
use App\Domain\HR\ValueObjects\DepartmentId;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentDepartmentRepository extends EloquentRepository implements DepartmentRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\Department::class);
    }

    public function findById(DepartmentId $id): ?Department
    {
        $model = $this->modelClass::find($id->value);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(DepartmentId $id): Department
    {
        $model = $this->modelClass::find($id->value);

        if (! $model) {
            throw new EntityNotFoundException(Department::class, $id->value);
        }

        return $this->toEntity($model);
    }

    public function findByCode(string $tenantId, string $code): ?Department
    {
        $model = $this->modelClass::where('tenant_id', $tenantId)
            ->where('code', $code)
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    /**
     * @return Department[]
     */
    public function findByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return Department[]
     */
    public function findActiveByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return Department[]
     */
    public function findByParent(string $tenantId, string $parentId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('parent_id', $parentId)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var Department $entity */
        $model = $this->modelClass::find($entity->id->value) ?? new $this->modelClass;
        $model->id = $entity->id->value;
        $model->tenant_id = $entity->tenant_id;
        $model->name = $entity->name;
        $model->code = $entity->code;
        $model->description = $entity->description;
        $model->parent_id = $entity->parent_id;
        $model->head_id = $entity->head_id;
        $model->is_active = $entity->is_active;

        return $model;
    }

    protected function toEntity(Model $model): Department
    {
        $department = new Department([
            'id' => new DepartmentId($model->id),
            'tenant_id' => $model->tenant_id,
            'name' => $model->name,
            'code' => $model->code,
            'description' => $model->description,
            'parent_id' => $model->parent_id,
            'head_id' => $model->head_id,
            'is_active' => $model->is_active,
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ]);

        $department->setRawAttributes($model->getAttributes(), true);

        return $department;
    }
}

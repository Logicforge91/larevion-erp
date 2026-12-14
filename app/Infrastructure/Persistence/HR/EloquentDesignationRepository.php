<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\HR;

use App\Domain\HR\Designation;
use App\Domain\HR\Repositories\DesignationRepository;
use App\Domain\HR\ValueObjects\DesignationId;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentDesignationRepository extends EloquentRepository implements DesignationRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\Designation::class);
    }

    public function findById(DesignationId $id): ?Designation
    {
        $model = $this->modelClass::find($id->value);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(DesignationId $id): Designation
    {
        $model = $this->modelClass::find($id->value);

        if (! $model) {
            throw new EntityNotFoundException(Designation::class, $id->value);
        }

        return $this->toEntity($model);
    }

    public function findByCode(string $tenantId, string $code): ?Designation
    {
        $model = $this->modelClass::where('tenant_id', $tenantId)
            ->where('code', $code)
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    /**
     * @return Designation[]
     */
    public function findByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return Designation[]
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
     * @return Designation[]
     */
    public function findByGrade(string $tenantId, int $grade): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('grade', $grade)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var Designation $entity */
        $model = $this->modelClass::find($entity->id->value) ?? new $this->modelClass;
        $model->id = $entity->id->value;
        $model->tenant_id = $entity->tenant_id;
        $model->name = $entity->name;
        $model->code = $entity->code;
        $model->description = $entity->description;
        $model->grade = $entity->grade;
        $model->min_salary = $entity->min_salary;
        $model->max_salary = $entity->max_salary;
        $model->is_active = $entity->is_active;

        return $model;
    }

    protected function toEntity(Model $model): Designation
    {
        $designation = new Designation([
            'id' => new DesignationId($model->id),
            'tenant_id' => $model->tenant_id,
            'name' => $model->name,
            'code' => $model->code,
            'description' => $model->description,
            'grade' => $model->grade,
            'min_salary' => $model->min_salary,
            'max_salary' => $model->max_salary,
            'is_active' => $model->is_active,
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ]);

        $designation->setRawAttributes($model->getAttributes(), true);

        return $designation;
    }
}

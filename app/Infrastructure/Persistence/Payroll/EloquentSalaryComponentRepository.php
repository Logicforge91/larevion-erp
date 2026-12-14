<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Payroll;

use App\Domain\Payroll\Entities\SalaryComponent;
use App\Domain\Payroll\Repositories\SalaryComponentRepository;
use App\Domain\Payroll\ValueObjects\SalaryComponentType;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentSalaryComponentRepository extends EloquentRepository implements SalaryComponentRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\SalaryComponent::class);
    }

    public function findById(string $id): ?SalaryComponent
    {
        $model = $this->modelClass::find($id);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(string $id): SalaryComponent
    {
        $model = $this->modelClass::find($id);
        if (! $model) {
            throw new EntityNotFoundException(SalaryComponent::class, $id);
        }

        return $this->toEntity($model);
    }

    public function findByCode(string $tenantId, string $code): ?SalaryComponent
    {
        $model = $this->modelClass::where('tenant_id', $tenantId)
            ->where('code', $code)
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    /**
     * @return SalaryComponent[]
     */
    public function findByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->orderBy('display_order')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return SalaryComponent[]
     */
    public function findActiveByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('display_order')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return SalaryComponent[]
     */
    public function findByType(string $tenantId, SalaryComponentType $type): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('type', $type->value)
            ->orderBy('display_order')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var SalaryComponent $entity */
        $model = $this->modelClass::find($entity->id) ?? new $this->modelClass;
        $model->id = $entity->id;
        $model->tenant_id = $entity->tenant_id;
        $model->code = $entity->code;
        $model->name = $entity->name;
        $model->description = $entity->description;
        $model->type = $entity->type->value;
        $model->is_taxable = $entity->is_taxable;
        $model->is_statutory = $entity->is_statutory;
        $model->display_order = $entity->display_order;
        $model->is_active = $entity->is_active;

        return $model;
    }

    protected function toEntity(Model $model): SalaryComponent
    {
        $component = new SalaryComponent([
            'id' => $model->id,
            'tenant_id' => $model->tenant_id,
            'code' => $model->code,
            'name' => $model->name,
            'description' => $model->description,
            'type' => new SalaryComponentType($model->type),
            'is_taxable' => $model->is_taxable,
            'is_statutory' => $model->is_statutory,
            'display_order' => $model->display_order,
            'is_active' => $model->is_active,
        ]);
        $component->setRawAttributes($model->getAttributes(), true);

        return $component;
    }
}

<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Finance;

use App\Domain\Finance\FeeStructure;
use App\Domain\Finance\Repositories\FeeStructureRepository;
use App\Domain\Finance\ValueObjects\FeeStructureId;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentFeeStructureRepository extends EloquentRepository implements FeeStructureRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\FeeStructure::class);
    }

    public function findById(FeeStructureId $id): ?FeeStructure
    {
        $model = $this->modelClass::find($id->value);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(FeeStructureId $id): FeeStructure
    {
        $model = $this->modelClass::find($id->value);

        if (! $model) {
            throw new EntityNotFoundException(FeeStructure::class, $id->value);
        }

        return $this->toEntity($model);
    }

    public function findByCode(string $tenantId, string $code): ?FeeStructure
    {
        $model = $this->modelClass::where('tenant_id', $tenantId)
            ->where('code', $code)
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    /**
     * @return FeeStructure[]
     */
    public function findByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return FeeStructure[]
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
     * @return FeeStructure[]
     */
    public function findByApplicableFor(string $tenantId, string $applicableFor): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('applicable_for', $applicableFor)
            ->where('is_active', true)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var FeeStructure $entity */
        $model = $this->modelClass::find($entity->id->value) ?? new $this->modelClass;
        $model->id = $entity->id->value;
        $model->tenant_id = $entity->tenant_id;
        $model->name = $entity->name;
        $model->code = $entity->code;
        $model->description = $entity->description;
        $model->applicable_for = $entity->applicable_for;
        $model->amount = $entity->amount;
        $model->frequency = $entity->frequency;
        $model->is_active = $entity->is_active;
        $model->rules = $entity->rules;

        return $model;
    }

    protected function toEntity(Model $model): FeeStructure
    {
        $structure = new FeeStructure([
            'id' => new FeeStructureId($model->id),
            'tenant_id' => $model->tenant_id,
            'name' => $model->name,
            'code' => $model->code,
            'description' => $model->description,
            'applicable_for' => $model->applicable_for,
            'amount' => $model->amount,
            'frequency' => $model->frequency,
            'is_active' => $model->is_active,
            'rules' => $model->rules ?? [],
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ]);

        $structure->setRawAttributes($model->getAttributes(), true);

        return $structure;
    }
}

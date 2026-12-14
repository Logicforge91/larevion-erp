<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Finance;

use App\Domain\Finance\ChartOfAccount;
use App\Domain\Finance\Repositories\ChartOfAccountRepository;
use App\Domain\Finance\ValueObjects\AccountId;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentChartOfAccountRepository extends EloquentRepository implements ChartOfAccountRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\ChartOfAccount::class);
    }

    public function findById(AccountId $id): ?ChartOfAccount
    {
        $model = $this->modelClass::find($id->value);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(AccountId $id): ChartOfAccount
    {
        $model = $this->modelClass::find($id->value);

        if (! $model) {
            throw new EntityNotFoundException(ChartOfAccount::class, $id->value);
        }

        return $this->toEntity($model);
    }

    public function findByCode(string $tenantId, string $code): ?ChartOfAccount
    {
        $model = $this->modelClass::where('tenant_id', $tenantId)
            ->where('code', $code)
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    /**
     * @return ChartOfAccount[]
     */
    public function findByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->orderBy('code')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return ChartOfAccount[]
     */
    public function findByType(string $tenantId, string $type): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('type', $type)
            ->orderBy('code')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return ChartOfAccount[]
     */
    public function findByParent(string $tenantId, string $parentId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('parent_id', $parentId)
            ->orderBy('code')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var ChartOfAccount $entity */
        $model = $this->modelClass::find($entity->id->value) ?? new $this->modelClass;
        $model->id = $entity->id->value;
        $model->tenant_id = $entity->tenant_id;
        $model->code = $entity->code;
        $model->name = $entity->name;
        $model->type = $entity->type;
        $model->sub_type = $entity->sub_type;
        $model->parent_id = $entity->parent_id;
        $model->description = $entity->description;
        $model->is_active = $entity->is_active;

        return $model;
    }

    protected function toEntity(Model $model): ChartOfAccount
    {
        $account = new ChartOfAccount([
            'id' => new AccountId($model->id),
            'tenant_id' => $model->tenant_id,
            'code' => $model->code,
            'name' => $model->name,
            'type' => $model->type,
            'sub_type' => $model->sub_type,
            'parent_id' => $model->parent_id,
            'description' => $model->description,
            'is_active' => $model->is_active,
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ]);

        $account->setRawAttributes($model->getAttributes(), true);

        return $account;
    }
}

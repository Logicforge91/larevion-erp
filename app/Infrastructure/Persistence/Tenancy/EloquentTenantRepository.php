<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Tenancy;

use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Domain\Tenancy\Repositories\TenantRepository;
use App\Domain\Tenancy\Tenant;
use App\Domain\Tenancy\ValueObjects\DomainName;
use App\Domain\Tenancy\ValueObjects\TenantId;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentTenantRepository extends EloquentRepository implements TenantRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\Tenant::class);
    }

    public function findByDomain(DomainName $domain): ?Tenant
    {
        $model = $this->modelClass::where('domain', $domain->value)->first();

        return $model ? $this->toEntity($model) : null;
    }

    public function findByDomainOrFail(DomainName $domain): Tenant
    {
        $model = $this->modelClass::where('domain', $domain->value)->first();

        if (! $model) {
            throw new EntityNotFoundException(Tenant::class, "domain:{$domain->value}");
        }

        return $this->toEntity($model);
    }

    public function existsByDomain(DomainName $domain): bool
    {
        return $this->modelClass::where('domain', $domain->value)->exists();
    }

    public function findById(TenantId $id): ?Tenant
    {
        $model = $this->modelClass::find($id->value);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(TenantId $id): Tenant
    {
        $model = $this->modelClass::find($id->value);

        if (! $model) {
            throw new EntityNotFoundException(Tenant::class, $id->value);
        }

        return $this->toEntity($model);
    }

    /**
     * @return Tenant[]
     */
    public function findActive(): array
    {
        return $this->modelClass::where('status', Tenant::STATUS_ACTIVE)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return Tenant[]
     */
    public function findByStatus(string $status): array
    {
        return $this->modelClass::where('status', $status)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var Tenant $entity */
        $model = $this->modelClass::find($entity->id->value) ?? new $this->modelClass;
        $model->id = $entity->id->value;
        $model->name = $entity->name;
        $model->domain = $entity->domain->value;
        $model->status = $entity->status;
        $model->settings = $entity->settings;
        $model->trial_ends_at = $entity->trial_ends_at;

        return $model;
    }

    protected function toEntity(Model $model): Tenant
    {
        $tenant = new Tenant([
            'id' => new TenantId($model->id),
            'name' => $model->name,
            'domain' => new DomainName($model->domain),
            'status' => $model->status,
            'settings' => $model->settings ?? [],
            'trial_ends_at' => $model->trial_ends_at,
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ]);

        $tenant->setRawAttributes($model->getAttributes(), true);

        return $tenant;
    }
}

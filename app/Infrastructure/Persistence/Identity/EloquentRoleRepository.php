<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Identity;

use App\Domain\Identity\Repositories\RoleRepository;
use App\Domain\Identity\Role;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentRoleRepository extends EloquentRepository implements RoleRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\Role::class);
    }

    public function findByName(string $name): ?Role
    {
        $model = $this->modelClass::where('name', $name)->first();

        return $model ? $this->toEntity($model) : null;
    }

    public function findByNameOrFail(string $name): Role
    {
        $model = $this->modelClass::where('name', $name)->first();

        if (! $model) {
            throw new EntityNotFoundException(Role::class, "name:{$name}");
        }

        return $this->toEntity($model);
    }

    public function existsByName(string $name): bool
    {
        return $this->modelClass::where('name', $name)->exists();
    }

    /**
     * @return Role[]
     */
    public function findByGuard(string $guardName): array
    {
        return $this->modelClass::where('guard_name', $guardName)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var Role $entity */
        $model = $this->modelClass::find($entity->id) ?? new $this->modelClass;
        $model->name = $entity->name;
        $model->guard_name = $entity->guard_name;
        $model->description = $entity->description;

        return $model;
    }

    protected function toEntity(Model $model): Role
    {
        $role = new Role([
            'id' => $model->id,
            'name' => $model->name,
            'guard_name' => $model->guard_name,
            'description' => $model->description,
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ]);

        $role->setRawAttributes($model->getAttributes(), true);

        return $role;
    }
}

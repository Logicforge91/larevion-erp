<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Identity;

use App\Domain\Identity\Repositories\UserRepository;
use App\Domain\Identity\User;
use App\Domain\Identity\ValueObjects\Email;
use App\Domain\Identity\ValueObjects\PasswordHash;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentUserRepository extends EloquentRepository implements UserRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\User::class);
    }

    public function findByEmail(string $email): ?User
    {
        $model = $this->modelClass::where('email', $email)->first();

        return $model ? $this->toEntity($model) : null;
    }

    public function findByEmailOrFail(string $email): User
    {
        $model = $this->modelClass::where('email', $email)->first();

        if (! $model) {
            throw new EntityNotFoundException(User::class, "email:{$email}");
        }

        return $this->toEntity($model);
    }

    public function existsByEmail(string $email): bool
    {
        return $this->modelClass::where('email', $email)->exists();
    }

    /**
     * @return User[]
     */
    public function findByRole(string $roleName, ?string $tenantId = null): array
    {
        $query = $this->modelClass::whereHas('roles', function ($q) use ($roleName) {
            $q->where('name', $roleName);
        });

        if ($tenantId) {
            $query->whereHas('roles', function ($q) use ($tenantId) {
                $q->wherePivot('tenant_id', $tenantId);
            });
        }

        return $query->get()->map(fn ($m) => $this->toEntity($m))->toArray();
    }

    /**
     * @return User[]
     */
    public function findByPermission(string $permissionName, ?string $tenantId = null): array
    {
        $query = $this->modelClass::whereHas('permissions', function ($q) use ($permissionName) {
            $q->where('name', $permissionName);
        });

        if ($tenantId) {
            $query->whereHas('permissions', function ($q) use ($tenantId) {
                $q->wherePivot('tenant_id', $tenantId);
            });
        }

        return $query->get()->map(fn ($m) => $this->toEntity($m))->toArray();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var User $entity */
        $model = $this->modelClass::find($entity->id) ?? new $this->modelClass;
        $model->name = $entity->name;
        $model->email = $entity->email->value;
        $model->password = $entity->password->value;
        $model->email_verified = $entity->email_verified;
        $model->remember_token = $entity->remember_token;

        return $model;
    }

    protected function toEntity(Model $model): User
    {
        $user = new User([
            'id' => $model->id,
            'name' => $model->name,
            'email' => new Email($model->email),
            'password' => new PasswordHash($model->password),
            'email_verified' => $model->email_verified,
            'remember_token' => $model->remember_token,
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ]);

        $user->setRawAttributes($model->getAttributes(), true);

        return $user;
    }
}

<?php

declare(strict_types=1);

namespace App\Domain\Identity\Repositories;

use App\Domain\Identity\User;
use App\Domain\Shared\Kernel\Repository;

interface UserRepository extends Repository
{
    public function findByEmail(string $email): ?User;

    public function findByEmailOrFail(string $email): User;

    public function existsByEmail(string $email): bool;

    /**
     * @return User[]
     */
    public function findByRole(string $roleName, ?string $tenantId = null): array;

    /**
     * @return User[]
     */
    public function findByPermission(string $permissionName, ?string $tenantId = null): array;
}

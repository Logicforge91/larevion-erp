<?php

declare(strict_types=1);

namespace App\Domain\Identity\Repositories;

use App\Domain\Identity\Permission;
use App\Domain\Shared\Kernel\Repository;

interface PermissionRepository extends Repository
{
    public function findByName(string $name): ?Permission;

    public function findByNameOrFail(string $name): Permission;

    public function existsByName(string $name): bool;

    /**
     * @return Permission[]
     */
    public function findByGuard(string $guardName): array;
}

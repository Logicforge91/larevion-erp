<?php

declare(strict_types=1);

namespace App\Domain\Identity\Repositories;

use App\Domain\Identity\Role;
use App\Domain\Shared\Kernel\Repository;

interface RoleRepository extends Repository
{
    public function findByName(string $name): ?Role;

    public function findByNameOrFail(string $name): Role;

    public function existsByName(string $name): bool;

    /**
     * @return Role[]
     */
    public function findByGuard(string $guardName): array;
}

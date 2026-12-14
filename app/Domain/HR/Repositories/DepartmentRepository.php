<?php

declare(strict_types=1);

namespace App\Domain\HR\Repositories;

use App\Domain\HR\Department;
use App\Domain\HR\ValueObjects\DepartmentId;
use App\Domain\Shared\Kernel\Repository;

/**
 * @extends Repository<Department>
 */
interface DepartmentRepository extends Repository
{
    public function findById(DepartmentId $id): ?Department;

    public function findByIdOrFail(DepartmentId $id): Department;

    public function findByCode(string $tenantId, string $code): ?Department;

    /**
     * @return Department[]
     */
    public function findByTenant(string $tenantId): array;

    /**
     * @return Department[]
     */
    public function findActiveByTenant(string $tenantId): array;

    /**
     * @return Department[]
     */
    public function findByParent(string $tenantId, string $parentId): array;
}

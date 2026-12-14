<?php

declare(strict_types=1);

namespace App\Domain\HR\Repositories;

use App\Domain\HR\Designation;
use App\Domain\HR\ValueObjects\DesignationId;
use App\Domain\Shared\Kernel\Repository;

/**
 * @extends Repository<Designation>
 */
interface DesignationRepository extends Repository
{
    public function findById(DesignationId $id): ?Designation;

    public function findByIdOrFail(DesignationId $id): Designation;

    public function findByCode(string $tenantId, string $code): ?Designation;

    /**
     * @return Designation[]
     */
    public function findByTenant(string $tenantId): array;

    /**
     * @return Designation[]
     */
    public function findActiveByTenant(string $tenantId): array;

    /**
     * @return Designation[]
     */
    public function findByGrade(string $tenantId, int $grade): array;
}

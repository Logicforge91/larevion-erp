<?php

declare(strict_types=1);

namespace App\Domain\Academics\Repositories;

use App\Domain\Academics\AcademicYear;
use App\Domain\Academics\ValueObjects\AcademicYearId;
use App\Domain\Shared\Kernel\Repository;

/**
 * @extends Repository<AcademicYear>
 */
interface AcademicYearRepository extends Repository
{
    public function findById(AcademicYearId $id): ?AcademicYear;

    public function findByIdOrFail(AcademicYearId $id): AcademicYear;

    /**
     * @return AcademicYear[]
     */
    public function findByTenant(string $tenantId): array;

    public function findActiveByTenant(string $tenantId): ?AcademicYear;

    public function findByCode(string $tenantId, string $code): ?AcademicYear;
}

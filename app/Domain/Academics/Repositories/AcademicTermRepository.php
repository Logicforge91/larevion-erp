<?php

declare(strict_types=1);

namespace App\Domain\Academics\Repositories;

use App\Domain\Academics\AcademicTerm;
use App\Domain\Academics\ValueObjects\AcademicTermId;
use App\Domain\Shared\Kernel\Repository;

/**
 * @extends Repository<AcademicTerm>
 */
interface AcademicTermRepository extends Repository
{
    public function findById(AcademicTermId $id): ?AcademicTerm;

    public function findByIdOrFail(AcademicTermId $id): AcademicTerm;

    /**
     * @return AcademicTerm[]
     */
    public function findByAcademicYear(string $academicYearId): array;

    /**
     * @return AcademicTerm[]
     */
    public function findByTenant(string $tenantId): array;

    public function findActiveByAcademicYear(string $academicYearId): ?AcademicTerm;
}

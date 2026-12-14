<?php

declare(strict_types=1);

namespace App\Domain\Academics\Repositories;

use App\Domain\Academics\AcademicClass;
use App\Domain\Academics\ValueObjects\AcademicClassId;
use App\Domain\Shared\Kernel\Repository;

/**
 * @extends Repository<AcademicClass>
 */
interface AcademicClassRepository extends Repository
{
    public function findById(AcademicClassId $id): ?AcademicClass;

    public function findByIdOrFail(AcademicClassId $id): AcademicClass;

    /**
     * @return AcademicClass[]
     */
    public function findByAcademicTerm(string $academicTermId): array;

    /**
     * @return AcademicClass[]
     */
    public function findByTenant(string $tenantId): array;

    /**
     * @return AcademicClass[]
     */
    public function findByGradeLevel(string $tenantId, int $gradeLevel): array;
}

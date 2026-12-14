<?php

declare(strict_types=1);

namespace App\Domain\Academics\Repositories;

use App\Domain\Academics\Subject;
use App\Domain\Academics\ValueObjects\SubjectId;
use App\Domain\Shared\Kernel\Repository;

/**
 * @extends Repository<Subject>
 */
interface SubjectRepository extends Repository
{
    public function findById(SubjectId $id): ?Subject;

    public function findByIdOrFail(SubjectId $id): Subject;

    /**
     * @return Subject[]
     */
    public function findByTenant(string $tenantId): array;

    /**
     * @return Subject[]
     */
    public function findActiveByTenant(string $tenantId): array;

    public function findByCode(string $tenantId, string $code): ?Subject;
}

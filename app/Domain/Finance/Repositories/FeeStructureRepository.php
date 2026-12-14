<?php

declare(strict_types=1);

namespace App\Domain\Finance\Repositories;

use App\Domain\Finance\FeeStructure;
use App\Domain\Finance\ValueObjects\FeeStructureId;
use App\Domain\Shared\Kernel\Repository;

/**
 * @extends Repository<FeeStructure>
 */
interface FeeStructureRepository extends Repository
{
    public function findById(FeeStructureId $id): ?FeeStructure;

    public function findByIdOrFail(FeeStructureId $id): FeeStructure;

    public function findByCode(string $tenantId, string $code): ?FeeStructure;

    /**
     * @return FeeStructure[]
     */
    public function findByTenant(string $tenantId): array;

    /**
     * @return FeeStructure[]
     */
    public function findActiveByTenant(string $tenantId): array;

    /**
     * @return FeeStructure[]
     */
    public function findByApplicableFor(string $tenantId, string $applicableFor): array;
}

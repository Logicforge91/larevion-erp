<?php

declare(strict_types=1);

namespace App\Domain\Finance\Repositories;

use App\Domain\Finance\ChartOfAccount;
use App\Domain\Finance\ValueObjects\AccountId;
use App\Domain\Shared\Kernel\Repository;

/**
 * @extends Repository<ChartOfAccount>
 */
interface ChartOfAccountRepository extends Repository
{
    public function findById(AccountId $id): ?ChartOfAccount;

    public function findByIdOrFail(AccountId $id): ChartOfAccount;

    public function findByCode(string $tenantId, string $code): ?ChartOfAccount;

    /**
     * @return ChartOfAccount[]
     */
    public function findByTenant(string $tenantId): array;

    /**
     * @return ChartOfAccount[]
     */
    public function findByType(string $tenantId, string $type): array;

    /**
     * @return ChartOfAccount[]
     */
    public function findByParent(string $tenantId, string $parentId): array;
}

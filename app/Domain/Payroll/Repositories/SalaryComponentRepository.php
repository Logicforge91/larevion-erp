<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Repositories;

use App\Domain\Payroll\Entities\SalaryComponent;
use App\Domain\Payroll\ValueObjects\SalaryComponentType;
use App\Domain\Shared\Kernel\Repository;

/**
 * @extends Repository<SalaryComponent>
 */
interface SalaryComponentRepository extends Repository
{
    public function findById(string $id): ?SalaryComponent;

    public function findByIdOrFail(string $id): SalaryComponent;

    public function findByCode(string $tenantId, string $code): ?SalaryComponent;

    /**
     * @return SalaryComponent[]
     */
    public function findByTenant(string $tenantId): array;

    /**
     * @return SalaryComponent[]
     */
    public function findActiveByTenant(string $tenantId): array;

    /**
     * @return SalaryComponent[]
     */
    public function findByType(string $tenantId, SalaryComponentType $type): array;
}

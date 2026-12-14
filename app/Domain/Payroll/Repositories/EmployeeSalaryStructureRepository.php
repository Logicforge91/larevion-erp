<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Repositories;

use App\Domain\Payroll\Entities\EmployeeSalaryStructure;
use App\Domain\Shared\Kernel\Repository;

/**
 * @extends Repository<EmployeeSalaryStructure>
 */
interface EmployeeSalaryStructureRepository extends Repository
{
    public function findById(string $id): ?EmployeeSalaryStructure;

    public function findByIdOrFail(string $id): EmployeeSalaryStructure;

    public function findByEmployee(string $employeeId): ?EmployeeSalaryStructure;

    public function findActiveByEmployee(string $employeeId, string $date): ?EmployeeSalaryStructure;

    /**
     * @return EmployeeSalaryStructure[]
     */
    public function findByTenant(string $tenantId): array;

    /**
     * @return EmployeeSalaryStructure[]
     */
    public function findActiveByTenant(string $tenantId): array;
}

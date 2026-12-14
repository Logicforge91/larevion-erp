<?php

declare(strict_types=1);

namespace App\Domain\HR\Repositories;

use App\Domain\HR\Employee;
use App\Domain\HR\ValueObjects\EmployeeId;
use App\Domain\HR\ValueObjects\EmploymentStatus;
use App\Domain\Shared\Kernel\Repository;

/**
 * @extends Repository<Employee>
 */
interface EmployeeRepository extends Repository
{
    public function findById(EmployeeId $id): ?Employee;

    public function findByIdOrFail(EmployeeId $id): Employee;

    public function findByEmployeeNumber(string $tenantId, string $employeeNumber): ?Employee;

    public function findByUserId(string $userId): ?Employee;

    /**
     * @return Employee[]
     */
    public function findByTenant(string $tenantId): array;

    /**
     * @return Employee[]
     */
    public function findByDepartment(string $departmentId): array;

    /**
     * @return Employee[]
     */
    public function findByDesignation(string $designationId): array;

    /**
     * @return Employee[]
     */
    public function findByStatus(string $tenantId, EmploymentStatus $status): array;

    /**
     * @return Employee[]
     */
    public function findByManager(string $managerId): array;
}

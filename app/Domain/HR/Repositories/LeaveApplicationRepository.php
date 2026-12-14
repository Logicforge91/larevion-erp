<?php

declare(strict_types=1);

namespace App\Domain\HR\Repositories;

use App\Domain\HR\LeaveApplication;
use App\Domain\HR\ValueObjects\LeaveApplicationId;
use App\Domain\HR\ValueObjects\LeaveStatus;
use App\Domain\Shared\Kernel\Repository;

/**
 * @extends Repository<LeaveApplication>
 */
interface LeaveApplicationRepository extends Repository
{
    public function findById(LeaveApplicationId $id): ?LeaveApplication;

    public function findByIdOrFail(LeaveApplicationId $id): LeaveApplication;

    /**
     * @return LeaveApplication[]
     */
    public function findByEmployee(string $employeeId): array;

    /**
     * @return LeaveApplication[]
     */
    public function findByStatus(string $tenantId, LeaveStatus $status): array;

    /**
     * @return LeaveApplication[]
     */
    public function findByDateRange(string $tenantId, \DateTimeInterface $startDate, \DateTimeInterface $endDate): array;

    /**
     * @return LeaveApplication[]
     */
    public function findAllByTenant(string $tenantId): array;
}

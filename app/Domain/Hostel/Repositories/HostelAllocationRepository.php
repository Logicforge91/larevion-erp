<?php

declare(strict_types=1);

namespace App\Domain\Hostel\Repositories;

use App\Domain\Hostel\Entities\HostelAllocation;
use App\Domain\Hostel\ValueObjects\AllocationStatus;
use App\Domain\Shared\Kernel\Repository;

/**
 * @extends Repository<HostelAllocation>
 */
interface HostelAllocationRepository extends Repository
{
    public function findById(string $id): ?HostelAllocation;

    public function findByIdOrFail(string $id): HostelAllocation;

    public function findByStudent(string $studentId): ?HostelAllocation;

    /**
     * @return HostelAllocation[]
     */
    public function findByHostel(string $hostelId): array;

    /**
     * @return HostelAllocation[]
     */
    public function findByRoom(string $roomId): array;

    /**
     * @return HostelAllocation[]
     */
    public function findByTenant(string $tenantId): array;

    /**
     * @return HostelAllocation[]
     */
    public function findByStatus(string $tenantId, AllocationStatus $status): array;

    /**
     * @return HostelAllocation[]
     */
    public function findActiveByTenant(string $tenantId): array;
}

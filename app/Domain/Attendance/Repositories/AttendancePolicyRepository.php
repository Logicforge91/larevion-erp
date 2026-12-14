<?php

declare(strict_types=1);

namespace App\Domain\Attendance\Repositories;

use App\Domain\Attendance\AttendancePolicy;
use App\Domain\Attendance\ValueObjects\AttendancePolicyId;
use App\Domain\Shared\Kernel\Repository;

/**
 * @extends Repository<AttendancePolicy>
 */
interface AttendancePolicyRepository extends Repository
{
    public function findById(AttendancePolicyId $id): ?AttendancePolicy;

    public function findByIdOrFail(AttendancePolicyId $id): AttendancePolicy;

    /**
     * @return AttendancePolicy[]
     */
    public function findByTenant(string $tenantId): array;

    public function findActiveByTenant(string $tenantId): ?AttendancePolicy;
}

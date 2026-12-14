<?php

declare(strict_types=1);

namespace App\Domain\Attendance\Repositories;

use App\Domain\Attendance\AttendanceSession;
use App\Domain\Attendance\ValueObjects\AttendanceSessionId;
use App\Domain\Attendance\ValueObjects\AttendanceStatus;
use App\Domain\Shared\Kernel\Repository;

/**
 * @extends Repository<AttendanceSession>
 */
interface AttendanceSessionRepository extends Repository
{
    public function findById(AttendanceSessionId $id): ?AttendanceSession;

    public function findByIdOrFail(AttendanceSessionId $id): AttendanceSession;

    /**
     * @return AttendanceSession[]
     */
    public function findByClass(string $classId): array;

    /**
     * @return AttendanceSession[]
     */
    public function findByTeacher(string $teacherId): array;

    /**
     * @return AttendanceSession[]
     */
    public function findByDateRange(string $tenantId, \DateTimeInterface $startDate, \DateTimeInterface $endDate): array;

    /**
     * @return AttendanceSession[]
     */
    public function findByStatus(string $tenantId, AttendanceStatus $status): array;

    public function findCurrentSession(string $classId, \DateTimeInterface $date): ?AttendanceSession;
}

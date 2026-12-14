<?php

declare(strict_types=1);

namespace App\Domain\Attendance\Repositories;

use App\Domain\Attendance\AttendanceRecord;
use App\Domain\Attendance\ValueObjects\AttendanceRecordId;
use App\Domain\Attendance\ValueObjects\AttendanceStatus;
use App\Domain\Shared\Kernel\Repository;

/**
 * @extends Repository<AttendanceRecord>
 */
interface AttendanceRecordRepository extends Repository
{
    public function findById(AttendanceRecordId $id): ?AttendanceRecord;

    public function findByIdOrFail(AttendanceRecordId $id): AttendanceRecord;

    /**
     * @return AttendanceRecord[]
     */
    public function findBySession(string $sessionId): array;

    /**
     * @return AttendanceRecord[]
     */
    public function findByStudent(string $studentId): array;

    /**
     * @return AttendanceRecord[]
     */
    public function findByStudentAndSession(string $studentId, string $sessionId): array;

    /**
     * @return AttendanceRecord[]
     */
    public function findByStatus(string $tenantId, AttendanceStatus $status): array;

    public function findOrCreate(
        string $tenantId,
        string $sessionId,
        string $studentId,
        AttendanceStatus $status
    ): AttendanceRecord;
}

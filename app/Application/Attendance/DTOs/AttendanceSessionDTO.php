<?php

declare(strict_types=1);

namespace App\Application\Attendance\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Attendance\AttendanceSession;

final class AttendanceSessionDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $classId,
        public readonly string $subjectId,
        public readonly string $teacherId,
        public readonly string $sessionDate,
        public readonly string $startTime,
        public readonly string $endTime,
        public readonly string $status,
        public readonly string $qrCode,
        public readonly int $totalStudents,
        public readonly int $presentCount,
        public readonly int $absentCount,
        public readonly int $lateCount,
        public readonly ?string $startedAt,
        public readonly ?string $completedAt,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            classId: $data['class_id'],
            subjectId: $data['subject_id'],
            teacherId: $data['teacher_id'],
            sessionDate: $data['session_date'],
            startTime: $data['start_time'],
            endTime: $data['end_time'],
            status: $data['status'],
            qrCode: $data['qr_code'],
            totalStudents: $data['total_students'],
            presentCount: $data['present_count'],
            absentCount: $data['absent_count'],
            lateCount: $data['late_count'],
            startedAt: $data['started_at'] ?? null,
            completedAt: $data['completed_at'] ?? null,
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(AttendanceSession $session): self
    {
        return new self(
            id: $session->id->value,
            tenantId: $session->tenant_id,
            classId: $session->class_id,
            subjectId: $session->subject_id,
            teacherId: $session->teacher_id,
            sessionDate: $session->session_date->format('Y-m-d'),
            startTime: $session->start_time,
            endTime: $session->end_time,
            status: $session->status->value,
            qrCode: $session->qr_code,
            totalStudents: $session->total_students,
            presentCount: $session->present_count,
            absentCount: $session->absent_count,
            lateCount: $session->late_count,
            startedAt: $session->started_at?->toISOString(),
            completedAt: $session->completed_at?->toISOString(),
            createdAt: $session->created_at?->toISOString(),
            updatedAt: $session->updated_at?->toISOString(),
        );
    }
}

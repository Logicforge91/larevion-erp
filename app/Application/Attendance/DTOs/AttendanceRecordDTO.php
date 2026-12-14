<?php

declare(strict_types=1);

namespace App\Application\Attendance\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Attendance\AttendanceRecord;

final class AttendanceRecordDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $sessionId,
        public readonly string $studentId,
        public readonly string $status,
        public readonly ?string $checkInTime,
        public readonly ?string $checkOutTime,
        public readonly ?string $markedBy,
        public readonly ?string $remarks,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            sessionId: $data['session_id'],
            studentId: $data['student_id'],
            status: $data['status'],
            checkInTime: $data['check_in_time'] ?? null,
            checkOutTime: $data['check_out_time'] ?? null,
            markedBy: $data['marked_by'] ?? null,
            remarks: $data['remarks'] ?? null,
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(AttendanceRecord $record): self
    {
        return new self(
            id: $record->id->value,
            tenantId: $record->tenant_id,
            sessionId: $record->session_id,
            studentId: $record->student_id,
            status: $record->status->value,
            checkInTime: $record->check_in_time,
            checkOutTime: $record->check_out_time,
            markedBy: $record->marked_by,
            remarks: $record->remarks,
            createdAt: $record->created_at?->toISOString(),
            updatedAt: $record->updated_at?->toISOString(),
        );
    }
}

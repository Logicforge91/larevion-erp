<?php

declare(strict_types=1);

namespace App\Application\HR\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\HR\LeaveApplication;

final class LeaveApplicationDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $employeeId,
        public readonly string $leaveType,
        public readonly string $startDate,
        public readonly string $endDate,
        public readonly int $totalDays,
        public readonly string $status,
        public readonly string $reason,
        public readonly ?string $approvedBy,
        public readonly ?string $approvedAt,
        public readonly ?string $rejectionReason,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            employeeId: $data['employee_id'],
            leaveType: $data['leave_type'],
            startDate: $data['start_date'],
            endDate: $data['end_date'],
            totalDays: $data['total_days'],
            status: $data['status'],
            reason: $data['reason'],
            approvedBy: $data['approved_by'] ?? null,
            approvedAt: $data['approved_at'] ?? null,
            rejectionReason: $data['rejection_reason'] ?? null,
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(LeaveApplication $leave): self
    {
        return new self(
            id: $leave->id->value,
            tenantId: $leave->tenant_id,
            employeeId: $leave->employee_id,
            leaveType: $leave->leave_type->value,
            startDate: $leave->start_date->format('Y-m-d'),
            endDate: $leave->end_date->format('Y-m-d'),
            totalDays: $leave->total_days,
            status: $leave->status->value,
            reason: $leave->reason,
            approvedBy: $leave->approved_by,
            approvedAt: $leave->approved_at?->toISOString(),
            rejectionReason: $leave->rejection_reason,
            createdAt: $leave->created_at?->toISOString(),
            updatedAt: $leave->updated_at?->toISOString(),
        );
    }
}

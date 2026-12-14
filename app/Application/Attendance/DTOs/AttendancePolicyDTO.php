<?php

declare(strict_types=1);

namespace App\Application\Attendance\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Attendance\AttendancePolicy;

final class AttendancePolicyDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $name,
        public readonly string $description,
        public readonly int $minimumAttendancePercentage,
        public readonly int $lateThresholdMinutes,
        public readonly int $halfDayThresholdMinutes,
        public readonly bool $autoMarkAbsent,
        public readonly array $rules,
        public readonly bool $isActive,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            name: $data['name'],
            description: $data['description'],
            minimumAttendancePercentage: $data['minimum_attendance_percentage'],
            lateThresholdMinutes: $data['late_threshold_minutes'],
            halfDayThresholdMinutes: $data['half_day_threshold_minutes'],
            autoMarkAbsent: $data['auto_mark_absent'],
            rules: $data['rules'] ?? [],
            isActive: $data['is_active'],
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(AttendancePolicy $policy): self
    {
        return new self(
            id: $policy->id->value,
            tenantId: $policy->tenant_id,
            name: $policy->name,
            description: $policy->description,
            minimumAttendancePercentage: $policy->minimum_attendance_percentage,
            lateThresholdMinutes: $policy->late_threshold_minutes,
            halfDayThresholdMinutes: $policy->half_day_threshold_minutes,
            autoMarkAbsent: $policy->auto_mark_absent,
            rules: $policy->rules,
            isActive: $policy->is_active,
            createdAt: $policy->created_at?->toISOString(),
            updatedAt: $policy->updated_at?->toISOString(),
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Domain\Attendance\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class AttendanceSessionCompleted extends DomainEvent
{
    public function __construct(
        public readonly string $sessionId,
        public readonly string $tenantId,
        public readonly string $classId,
        public readonly int $presentCount,
        public readonly int $absentCount,
        public readonly int $lateCount,
    ) {}

    public function toArray(): array
    {
        return [
            'session_id' => $this->sessionId,
            'tenant_id' => $this->tenantId,
            'class_id' => $this->classId,
            'present_count' => $this->presentCount,
            'absent_count' => $this->absentCount,
            'late_count' => $this->lateCount,
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Domain\Attendance\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class AttendanceSessionStarted extends DomainEvent
{
    public function __construct(
        public readonly string $sessionId,
        public readonly string $tenantId,
        public readonly string $classId,
        public readonly string $subjectId,
        public readonly string $teacherId,
    ) {}

    public function toArray(): array
    {
        return [
            'session_id' => $this->sessionId,
            'tenant_id' => $this->tenantId,
            'class_id' => $this->classId,
            'subject_id' => $this->subjectId,
            'teacher_id' => $this->teacherId,
        ];
    }
}

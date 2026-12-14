<?php

declare(strict_types=1);

namespace App\Domain\Students\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class StudentGraduated extends DomainEvent
{
    public function __construct(
        public readonly string $studentId,
        public readonly string $tenantId,
        public readonly string $admissionNumber,
    ) {}

    public function toArray(): array
    {
        return [
            'student_id' => $this->studentId,
            'tenant_id' => $this->tenantId,
            'admission_number' => $this->admissionNumber,
        ];
    }
}

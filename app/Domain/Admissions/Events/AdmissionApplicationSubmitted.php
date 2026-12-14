<?php

declare(strict_types=1);

namespace App\Domain\Admissions\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class AdmissionApplicationSubmitted extends DomainEvent
{
    public function __construct(
        public readonly string $applicationId,
        public readonly string $tenantId,
        public readonly string $studentName,
        public readonly string $studentEmail,
        public readonly string $applyingForGrade,
    ) {}

    public function toArray(): array
    {
        return [
            'application_id' => $this->applicationId,
            'tenant_id' => $this->tenantId,
            'student_name' => $this->studentName,
            'student_email' => $this->studentEmail,
            'applying_for_grade' => $this->applyingForGrade,
        ];
    }
}

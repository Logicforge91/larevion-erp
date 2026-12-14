<?php

declare(strict_types=1);

namespace App\Domain\Students\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class StudentPromoted extends DomainEvent
{
    public function __construct(
        public readonly string $studentId,
        public readonly string $tenantId,
        public readonly ?string $fromClassId,
        public readonly ?string $fromSectionId,
        public readonly string $toClassId,
        public readonly string $toSectionId,
    ) {}

    public function toArray(): array
    {
        return [
            'student_id' => $this->studentId,
            'tenant_id' => $this->tenantId,
            'from_class_id' => $this->fromClassId,
            'from_section_id' => $this->fromSectionId,
            'to_class_id' => $this->toClassId,
            'to_section_id' => $this->toSectionId,
        ];
    }
}

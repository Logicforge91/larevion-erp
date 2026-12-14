<?php

declare(strict_types=1);

namespace App\Application\Admissions\Commands;

use App\Application\Shared\Kernel\Command;

final readonly class SubmitAdmissionApplicationCommand implements Command
{
    public function __construct(
        public string $tenantId,
        public string $studentName,
        public string $studentEmail,
        public string $studentPhone,
        public string $applyingForGrade,
        public array $documents = [],
    ) {}
}

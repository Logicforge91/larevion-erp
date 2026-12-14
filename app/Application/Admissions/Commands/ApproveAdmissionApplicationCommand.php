<?php

declare(strict_types=1);

namespace App\Application\Admissions\Commands;

use App\Application\Shared\Kernel\Command;

final readonly class ApproveAdmissionApplicationCommand implements Command
{
    public function __construct(
        public string $applicationId,
        public string $reviewedBy,
    ) {}
}

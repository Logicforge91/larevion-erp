<?php

declare(strict_types=1);

namespace App\Application\Academics\Commands;

use App\Application\Shared\Kernel\Command;

final readonly class ActivateAcademicYearCommand implements Command
{
    public function __construct(
        public string $academicYearId,
    ) {}
}

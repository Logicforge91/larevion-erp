<?php

declare(strict_types=1);

namespace App\Application\Academics\Commands;

use App\Application\Shared\Kernel\Command;

final readonly class CreateAcademicClassCommand implements Command
{
    public function __construct(
        public string $tenantId,
        public string $academicYearId,
        public string $academicTermId,
        public string $name,
        public string $code,
        public int $gradeLevel,
        public int $capacity = 40,
    ) {}
}

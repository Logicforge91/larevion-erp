<?php

declare(strict_types=1);

namespace App\Application\Academics\Commands;

use App\Application\Shared\Kernel\Command;

final readonly class CreateAcademicTermCommand implements Command
{
    public function __construct(
        public string $tenantId,
        public string $academicYearId,
        public string $name,
        public string $code,
        public string $startDate,
        public string $endDate,
        public int $sequence,
    ) {}
}

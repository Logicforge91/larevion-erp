<?php

declare(strict_types=1);

namespace App\Application\Academics\Commands;

use App\Application\Shared\Kernel\Command;

final readonly class CreateSubjectCommand implements Command
{
    public function __construct(
        public string $tenantId,
        public string $name,
        public string $code,
        public string $description = '',
        public int $credits = 3,
        public bool $isCore = false,
    ) {}
}

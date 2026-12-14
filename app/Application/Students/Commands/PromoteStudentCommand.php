<?php

declare(strict_types=1);

namespace App\Application\Students\Commands;

use App\Application\Shared\Kernel\Command;

final readonly class PromoteStudentCommand implements Command
{
    public function __construct(
        public string $studentId,
        public string $newClassId,
        public string $newSectionId,
    ) {}
}

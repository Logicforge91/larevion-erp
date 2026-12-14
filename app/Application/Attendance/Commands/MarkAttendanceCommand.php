<?php

declare(strict_types=1);

namespace App\Application\Attendance\Commands;

use App\Application\Shared\Kernel\Command;

final readonly class MarkAttendanceCommand implements Command
{
    public function __construct(
        public string $tenantId,
        public string $sessionId,
        public string $studentId,
        public string $status,
        public ?string $markedBy = null,
        public ?string $remarks = null,
    ) {}
}

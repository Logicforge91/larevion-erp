<?php

declare(strict_types=1);

namespace App\Application\Attendance\Commands;

use App\Application\Shared\Kernel\Command;

final readonly class StartAttendanceSessionCommand implements Command
{
    public function __construct(
        public string $sessionId,
    ) {}
}

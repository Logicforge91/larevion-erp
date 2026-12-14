<?php

declare(strict_types=1);

namespace App\Application\Attendance\Queries;

use App\Application\Shared\Kernel\Query;

final readonly class GetAttendanceSessionQuery implements Query
{
    public function __construct(
        public string $sessionId,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Application\Attendance\Queries;

use App\Application\Shared\Kernel\Query;

final readonly class ListAttendanceSessionsQuery implements Query
{
    public function __construct(
        public string $tenantId,
        public ?string $classId = null,
        public ?string $teacherId = null,
        public ?string $startDate = null,
        public ?string $endDate = null,
        public ?string $status = null,
    ) {}
}

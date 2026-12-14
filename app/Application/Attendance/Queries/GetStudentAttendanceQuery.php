<?php

declare(strict_types=1);

namespace App\Application\Attendance\Queries;

use App\Application\Shared\Kernel\Query;

final readonly class GetStudentAttendanceQuery implements Query
{
    public function __construct(
        public string $studentId,
        public ?string $startDate = null,
        public ?string $endDate = null,
    ) {}
}

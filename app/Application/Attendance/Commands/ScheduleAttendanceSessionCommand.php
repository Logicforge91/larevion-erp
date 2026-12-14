<?php

declare(strict_types=1);

namespace App\Application\Attendance\Commands;

use App\Application\Shared\Kernel\Command;

final readonly class ScheduleAttendanceSessionCommand implements Command
{
    public function __construct(
        public string $tenantId,
        public string $classId,
        public string $subjectId,
        public string $teacherId,
        public string $sessionDate,
        public string $startTime,
        public string $endTime,
    ) {}
}

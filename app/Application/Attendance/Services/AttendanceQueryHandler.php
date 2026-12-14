<?php

declare(strict_types=1);

namespace App\Application\Attendance\Services;

use App\Application\Attendance\DTOs\AttendanceRecordDTO;
use App\Application\Attendance\DTOs\AttendanceSessionDTO;
use App\Application\Attendance\Queries\GetAttendanceSessionQuery;
use App\Application\Attendance\Queries\GetStudentAttendanceQuery;
use App\Application\Attendance\Queries\ListAttendanceSessionsQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Attendance\Repositories\AttendanceRecordRepository;
use App\Domain\Attendance\Repositories\AttendanceSessionRepository;
use App\Domain\Attendance\ValueObjects\AttendanceSessionId;
use App\Domain\Attendance\ValueObjects\AttendanceStatus;

final class AttendanceQueryHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private AttendanceSessionRepository $sessionRepository,
        private AttendanceRecordRepository $recordRepository,
    ) {}

    public function handle(Query $query): mixed
    {
        return match (true) {
            $query instanceof GetAttendanceSessionQuery => $this->getSession($query),
            $query instanceof ListAttendanceSessionsQuery => $this->listSessions($query),
            $query instanceof GetStudentAttendanceQuery => $this->getStudentAttendance($query),
            default => throw new \InvalidArgumentException('Unsupported query'),
        };
    }

    private function getSession(GetAttendanceSessionQuery $query): AttendanceSessionDTO
    {
        $session = $this->sessionRepository->findByIdOrFail(new AttendanceSessionId($query->sessionId));

        return AttendanceSessionDTO::fromEntity($session);
    }

    /**
     * @return AttendanceSessionDTO[]
     */
    private function listSessions(ListAttendanceSessionsQuery $query): array
    {
        if ($query->classId) {
            $sessions = $this->sessionRepository->findByClass($query->classId);
        } elseif ($query->teacherId) {
            $sessions = $this->sessionRepository->findByTeacher($query->teacherId);
        } elseif ($query->startDate && $query->endDate) {
            $sessions = $this->sessionRepository->findByDateRange(
                $query->tenantId,
                new \DateTime($query->startDate),
                new \DateTime($query->endDate)
            );
        } elseif ($query->status) {
            $sessions = $this->sessionRepository->findByStatus(
                $query->tenantId,
                new AttendanceStatus($query->status)
            );
        } else {
            $sessions = $this->sessionRepository->findByDateRange(
                $query->tenantId,
                new \DateTime('first day of this month'),
                new \DateTime('last day of this month')
            );
        }

        return array_map(
            AttendanceSessionDTO::fromEntity(...),
            $sessions
        );
    }

    /**
     * @return AttendanceRecordDTO[]
     */
    private function getStudentAttendance(GetStudentAttendanceQuery $query): array
    {
        $records = $this->recordRepository->findByStudent($query->studentId);

        if ($query->startDate || $query->endDate) {
            $records = array_filter($records, function ($record) use ($query) {
                $createdAt = $record->created_at;
                if (! $createdAt) {
                    return true;
                }

                $date = new \DateTime($createdAt);
                if ($query->startDate && $date < new \DateTime($query->startDate)) {
                    return false;
                }
                if ($query->endDate && $date > new \DateTime($query->endDate)) {
                    return false;
                }

                return true;
            });
        }

        return array_map(
            AttendanceRecordDTO::fromEntity(...),
            array_values($records)
        );
    }
}

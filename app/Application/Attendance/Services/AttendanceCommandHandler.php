<?php

declare(strict_types=1);

namespace App\Application\Attendance\Services;

use App\Application\Attendance\Commands\CancelAttendanceSessionCommand;
use App\Application\Attendance\Commands\CompleteAttendanceSessionCommand;
use App\Application\Attendance\Commands\MarkAttendanceCommand;
use App\Application\Attendance\Commands\ScheduleAttendanceSessionCommand;
use App\Application\Attendance\Commands\StartAttendanceSessionCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Attendance\AttendanceSession;
use App\Domain\Attendance\Repositories\AttendanceRecordRepository;
use App\Domain\Attendance\Repositories\AttendanceSessionRepository;
use App\Domain\Attendance\ValueObjects\AttendanceSessionId;
use App\Domain\Attendance\ValueObjects\AttendanceStatus;

final class AttendanceCommandHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private AttendanceSessionRepository $sessionRepository,
        private AttendanceRecordRepository $recordRepository,
    ) {}

    public function handle(Command $command): void
    {
        match (true) {
            $command instanceof ScheduleAttendanceSessionCommand => $this->scheduleSession($command),
            $command instanceof StartAttendanceSessionCommand => $this->startSession($command),
            $command instanceof CompleteAttendanceSessionCommand => $this->completeSession($command),
            $command instanceof CancelAttendanceSessionCommand => $this->cancelSession($command),
            $command instanceof MarkAttendanceCommand => $this->markAttendance($command),
            default => throw new \InvalidArgumentException('Unsupported command'),
        };
    }

    private function scheduleSession(ScheduleAttendanceSessionCommand $command): void
    {
        $this->transaction(function () use ($command) {
            $session = AttendanceSession::schedule(
                $command->tenantId,
                $command->classId,
                $command->subjectId,
                $command->teacherId,
                new \DateTime($command->sessionDate),
                $command->startTime,
                $command->endTime
            );

            $this->sessionRepository->save($session);
        });
    }

    private function startSession(StartAttendanceSessionCommand $command): void
    {
        $this->transaction(function () use ($command) {
            $session = $this->sessionRepository->findByIdOrFail(new AttendanceSessionId($command->sessionId));
            $session->start();
            $this->sessionRepository->save($session);
        });
    }

    private function completeSession(CompleteAttendanceSessionCommand $command): void
    {
        $this->transaction(function () use ($command) {
            $session = $this->sessionRepository->findByIdOrFail(new AttendanceSessionId($command->sessionId));
            $session->complete();
            $this->sessionRepository->save($session);
        });
    }

    private function cancelSession(CancelAttendanceSessionCommand $command): void
    {
        $this->transaction(function () use ($command) {
            $session = $this->sessionRepository->findByIdOrFail(new AttendanceSessionId($command->sessionId));
            $session->cancel();
            $this->sessionRepository->save($session);
        });
    }

    private function markAttendance(MarkAttendanceCommand $command): void
    {
        $this->transaction(function () use ($command) {
            $status = new AttendanceStatus($command->status);

            $record = $this->recordRepository->findOrCreate(
                $command->tenantId,
                $command->sessionId,
                $command->studentId,
                $status
            );

            if ($command->markedBy) {
                $record->updateStatus($status, $command->markedBy, $command->remarks);
            }

            // Update session counts
            $session = $this->sessionRepository->findByIdOrFail(new AttendanceSessionId($command->sessionId));
            $records = $this->recordRepository->findBySession($command->sessionId);

            $present = count(array_filter($records, fn ($r) => $r->status->isPresent()));
            $absent = count(array_filter($records, fn ($r) => $r->status->isAbsent()));
            $late = count(array_filter($records, fn ($r) => $r->status->value === AttendanceStatus::LATE));

            $session->updateCounts($present, $absent, $late);
            $this->sessionRepository->save($session);
        });
    }
}

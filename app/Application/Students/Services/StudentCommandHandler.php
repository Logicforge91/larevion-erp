<?php

declare(strict_types=1);

namespace App\Application\Students\Services;

use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Application\Students\Commands\EnrollStudentCommand;
use App\Application\Students\Commands\GraduateStudentCommand;
use App\Application\Students\Commands\PromoteStudentCommand;
use App\Application\Students\Commands\TransferStudentCommand;
use App\Domain\Students\Repositories\StudentRepository;
use App\Domain\Students\Student;
use App\Domain\Students\ValueObjects\StudentId;

final class StudentCommandHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private StudentRepository $repository,
    ) {}

    public function handle(Command $command): void
    {
        match (true) {
            $command instanceof EnrollStudentCommand => $this->enrollStudent($command),
            $command instanceof PromoteStudentCommand => $this->promoteStudent($command),
            $command instanceof TransferStudentCommand => $this->transferStudent($command),
            $command instanceof GraduateStudentCommand => $this->graduateStudent($command),
            default => throw new \InvalidArgumentException('Unsupported command'),
        };
    }

    private function enrollStudent(EnrollStudentCommand $command): void
    {
        $this->transaction(function () use ($command) {
            if ($this->repository->existsByAdmissionNumber($command->tenantId, $command->admissionNumber)) {
                throw new \DomainException('Student with this admission number already exists');
            }

            $student = Student::enroll(
                $command->tenantId,
                $command->userId,
                $command->admissionNumber,
                $command->firstName,
                $command->lastName,
                $command->dateOfBirth,
                $command->gender,
                $command->address,
                $command->emergencyContacts
            );

            $this->repository->save($student);
        });
    }

    private function promoteStudent(PromoteStudentCommand $command): void
    {
        $this->transaction(function () use ($command) {
            $student = $this->repository->findByIdOrFail(new StudentId($command->studentId));
            $student->promote($command->newClassId, $command->newSectionId);
            $this->repository->save($student);
        });
    }

    private function transferStudent(TransferStudentCommand $command): void
    {
        $this->transaction(function () use ($command) {
            $student = $this->repository->findByIdOrFail(new StudentId($command->studentId));
            $student->transfer($command->newTenantId, $command->reason);
            $this->repository->save($student);
        });
    }

    private function graduateStudent(GraduateStudentCommand $command): void
    {
        $this->transaction(function () use ($command) {
            $student = $this->repository->findByIdOrFail(new StudentId($command->studentId));
            $student->graduate();
            $this->repository->save($student);
        });
    }
}

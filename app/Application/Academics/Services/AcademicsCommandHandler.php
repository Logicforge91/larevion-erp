<?php

declare(strict_types=1);

namespace App\Application\Academics\Services;

use App\Application\Academics\Commands\ActivateAcademicYearCommand;
use App\Application\Academics\Commands\CreateAcademicClassCommand;
use App\Application\Academics\Commands\CreateAcademicTermCommand;
use App\Application\Academics\Commands\CreateAcademicYearCommand;
use App\Application\Academics\Commands\CreateSubjectCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Academics\AcademicClass;
use App\Domain\Academics\AcademicTerm;
use App\Domain\Academics\AcademicYear;
use App\Domain\Academics\Repositories\AcademicClassRepository;
use App\Domain\Academics\Repositories\AcademicTermRepository;
use App\Domain\Academics\Repositories\AcademicYearRepository;
use App\Domain\Academics\Repositories\SubjectRepository;
use App\Domain\Academics\Subject;
use App\Domain\Academics\ValueObjects\AcademicYearId;

final class AcademicsCommandHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private AcademicYearRepository $yearRepository,
        private AcademicTermRepository $termRepository,
        private AcademicClassRepository $classRepository,
        private SubjectRepository $subjectRepository,
    ) {}

    public function handle(Command $command): void
    {
        match (true) {
            $command instanceof CreateAcademicYearCommand => $this->createAcademicYear($command),
            $command instanceof ActivateAcademicYearCommand => $this->activateAcademicYear($command),
            $command instanceof CreateAcademicTermCommand => $this->createAcademicTerm($command),
            $command instanceof CreateAcademicClassCommand => $this->createAcademicClass($command),
            $command instanceof CreateSubjectCommand => $this->createSubject($command),
            default => throw new \InvalidArgumentException('Unsupported command'),
        };
    }

    private function createAcademicYear(CreateAcademicYearCommand $command): void
    {
        $this->transaction(function () use ($command) {
            $year = AcademicYear::create(
                $command->tenantId,
                $command->name,
                $command->code,
                new \DateTime($command->startDate),
                new \DateTime($command->endDate)
            );

            $this->yearRepository->save($year);
        });
    }

    private function activateAcademicYear(ActivateAcademicYearCommand $command): void
    {
        $this->transaction(function () use ($command) {
            $year = $this->yearRepository->findByIdOrFail(new AcademicYearId($command->academicYearId));

            // Deactivate other years in the same tenant
            $activeYear = $this->yearRepository->findActiveByTenant($year->tenant_id);
            if ($activeYear && $activeYear->id->value !== $year->id->value) {
                $activeYear->deactivate();
                $this->yearRepository->save($activeYear);
            }

            $year->activate();
            $this->yearRepository->save($year);
        });
    }

    private function createAcademicTerm(CreateAcademicTermCommand $command): void
    {
        $this->transaction(function () use ($command) {
            $year = $this->yearRepository->findByIdOrFail(new AcademicYearId($command->academicYearId));

            $term = AcademicTerm::create(
                $command->tenantId,
                $command->academicYearId,
                $command->name,
                $command->code,
                new \DateTime($command->startDate),
                new \DateTime($command->endDate),
                $command->sequence
            );

            $this->termRepository->save($term);
        });
    }

    private function createAcademicClass(CreateAcademicClassCommand $command): void
    {
        $this->transaction(function () use ($command) {
            $class = AcademicClass::create(
                $command->tenantId,
                $command->academicYearId,
                $command->academicTermId,
                $command->name,
                $command->code,
                $command->gradeLevel,
                $command->capacity
            );

            $this->classRepository->save($class);
        });
    }

    private function createSubject(CreateSubjectCommand $command): void
    {
        $this->transaction(function () use ($command) {
            $subject = Subject::create(
                $command->tenantId,
                $command->name,
                $command->code,
                $command->description,
                $command->credits,
                $command->isCore
            );

            $this->subjectRepository->save($subject);
        });
    }
}

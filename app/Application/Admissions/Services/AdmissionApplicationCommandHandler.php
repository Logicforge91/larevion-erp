<?php

declare(strict_types=1);

namespace App\Application\Admissions\Services;

use App\Application\Admissions\Commands\ApproveAdmissionApplicationCommand;
use App\Application\Admissions\Commands\RejectAdmissionApplicationCommand;
use App\Application\Admissions\Commands\SubmitAdmissionApplicationCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Admissions\AdmissionApplication;
use App\Domain\Admissions\Repositories\AdmissionApplicationRepository;
use App\Domain\Admissions\ValueObjects\ApplicationId;

final class AdmissionApplicationCommandHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private AdmissionApplicationRepository $repository,
    ) {}

    public function handle(Command $command): void
    {
        match (true) {
            $command instanceof SubmitAdmissionApplicationCommand => $this->submitApplication($command),
            $command instanceof ApproveAdmissionApplicationCommand => $this->approveApplication($command),
            $command instanceof RejectAdmissionApplicationCommand => $this->rejectApplication($command),
            default => throw new \InvalidArgumentException('Unsupported command'),
        };
    }

    private function submitApplication(SubmitAdmissionApplicationCommand $command): void
    {
        $this->transaction(function () use ($command) {
            $application = AdmissionApplication::submit(
                $command->tenantId,
                $command->studentName,
                $command->studentEmail,
                $command->studentPhone,
                $command->applyingForGrade,
                $command->documents
            );

            $this->repository->save($application);
        });
    }

    private function approveApplication(ApproveAdmissionApplicationCommand $command): void
    {
        $this->transaction(function () use ($command) {
            $application = $this->repository->findByIdOrFail(new ApplicationId($command->applicationId));
            $application->approve($command->reviewedBy);
            $this->repository->save($application);
        });
    }

    private function rejectApplication(RejectAdmissionApplicationCommand $command): void
    {
        $this->transaction(function () use ($command) {
            $application = $this->repository->findByIdOrFail(new ApplicationId($command->applicationId));
            $application->reject($command->reviewedBy, $command->reason);
            $this->repository->save($application);
        });
    }
}

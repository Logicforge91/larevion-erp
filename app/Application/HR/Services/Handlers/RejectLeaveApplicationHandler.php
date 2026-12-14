<?php

declare(strict_types=1);

namespace App\Application\HR\Services\Handlers;

use App\Application\HR\Commands\RejectLeaveApplicationCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\HR\Repositories\LeaveApplicationRepository;
use App\Domain\HR\ValueObjects\LeaveApplicationId;

final class RejectLeaveApplicationHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly LeaveApplicationRepository $leaveApplicationRepository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof RejectLeaveApplicationCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
        $leaveApplication = $this->leaveApplicationRepository->findByIdOrFail(
            new LeaveApplicationId($command->leaveApplicationId)
        );

        if ($command->tenantId !== $leaveApplication->tenant_id) {
            throw new \InvalidArgumentException('Leave application does not belong to this tenant');
        }

        $leaveApplication->reject($command->rejectionReason);

        $this->leaveApplicationRepository->save($leaveApplication);
    }
}

<?php

declare(strict_types=1);

namespace App\Application\HR\Services\Handlers;

use App\Application\HR\Commands\ApproveLeaveApplicationCommand;
use App\Application\HR\DTOs\LeaveApplicationDTO;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\HR\Repositories\LeaveApplicationRepository;
use App\Domain\HR\ValueObjects\LeaveApplicationId;

final class ApproveLeaveApplicationHandler implements CommandHandler
{
    public function __construct(
        private readonly LeaveApplicationRepository $leaveApplicationRepository,
    ) {}

    public function handle(ApproveLeaveApplicationCommand $command): LeaveApplicationDTO
    {
        $leaveApplication = $this->leaveApplicationRepository->findByIdOrFail(
            new LeaveApplicationId($command->leaveApplicationId)
        );

        if ($command->tenantId !== $leaveApplication->tenant_id) {
            throw new \InvalidArgumentException('Leave application does not belong to this tenant');
        }

        $leaveApplication->approve($command->approvedBy);

        $this->leaveApplicationRepository->save($leaveApplication);

        return LeaveApplicationDTO::fromEntity($leaveApplication);
    }
}

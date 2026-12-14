<?php

declare(strict_types=1);

namespace App\Application\HR\Services\Handlers;

use App\Application\HR\DTOs\LeaveApplicationDTO;
use App\Application\HR\Queries\GetLeaveApplicationQuery;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\HR\LeaveApplication;
use App\Domain\HR\Repositories\LeaveApplicationRepository;
use App\Domain\HR\ValueObjects\LeaveApplicationId;
use App\Domain\Shared\Kernel\EntityNotFoundException;

final class GetLeaveApplicationHandler implements QueryHandler
{
    public function __construct(
        private readonly LeaveApplicationRepository $leaveApplicationRepository,
    ) {}

    public function handle(GetLeaveApplicationQuery $query): LeaveApplicationDTO
    {
        $leaveApplication = $this->leaveApplicationRepository->findByIdOrFail(
            new LeaveApplicationId($query->leaveApplicationId)
        );

        if ($query->tenantId !== $leaveApplication->tenant_id) {
            throw new EntityNotFoundException(LeaveApplication::class, $query->leaveApplicationId);
        }

        return LeaveApplicationDTO::fromEntity($leaveApplication);
    }
}

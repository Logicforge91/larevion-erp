<?php

declare(strict_types=1);

namespace App\Application\HR\Services\Handlers;

use App\Application\HR\Commands\CreateLeaveApplicationCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\HR\LeaveApplication;
use App\Domain\HR\Repositories\LeaveApplicationRepository;
use App\Domain\HR\ValueObjects\LeaveStatus;
use App\Domain\HR\ValueObjects\LeaveType;
use Illuminate\Support\Carbon;

final class CreateLeaveApplicationHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly LeaveApplicationRepository $leaveApplicationRepository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof CreateLeaveApplicationCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
        $startDate = Carbon::parse($command->startDate);
        $endDate = Carbon::parse($command->endDate);

        if ($endDate->lt($startDate)) {
            throw new \InvalidArgumentException('End date cannot be before start date');
        }

        $totalDays = $startDate->diffInDays($endDate) + 1;

        $leaveApplication = LeaveApplication::create([
            'tenant_id' => $command->tenantId,
            'employee_id' => $command->employeeId,
            'leave_type' => $command->leaveType,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'total_days' => $totalDays,
            'status' => $command->leaveType->value === LeaveType::UNPAID
                ? LeaveStatus::APPROVED
                : LeaveStatus::PENDING,
            'reason' => $command->reason,
        ]);

        $this->leaveApplicationRepository->save($leaveApplication);
    }
}

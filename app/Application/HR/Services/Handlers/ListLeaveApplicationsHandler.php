<?php

declare(strict_types=1);

namespace App\Application\HR\Services\Handlers;

use App\Application\HR\DTOs\LeaveApplicationDTO;
use App\Application\HR\Queries\ListLeaveApplicationsQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\HR\Repositories\LeaveApplicationRepository;
use App\Domain\HR\ValueObjects\LeaveStatus;
use Illuminate\Support\Carbon;

final class ListLeaveApplicationsHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly LeaveApplicationRepository $leaveApplicationRepository,
    ) {}

    /**
     * @return LeaveApplicationDTO[]
     */
    public function handle(Query $query): mixed
    {
        if (! $query instanceof ListLeaveApplicationsQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }
        if ($query->employeeId) {
            $leaves = $this->leaveApplicationRepository->findByEmployee($query->employeeId);
        } elseif ($query->status) {
            $leaves = $this->leaveApplicationRepository->findByStatus(
                $query->tenantId,
                new LeaveStatus($query->status)
            );
        } elseif ($query->startDate && $query->endDate) {
            $leaves = $this->leaveApplicationRepository->findByDateRange(
                $query->tenantId,
                Carbon::parse($query->startDate),
                Carbon::parse($query->endDate)
            );
        } else {
            $leaves = $this->leaveApplicationRepository->findAllByTenant($query->tenantId);
        }

        // Pagination
        $offset = ($query->page - 1) * $query->perPage;
        $leaves = array_slice($leaves, $offset, $query->perPage);

        return array_map(fn ($l) => LeaveApplicationDTO::fromEntity($l), $leaves);
    }
}

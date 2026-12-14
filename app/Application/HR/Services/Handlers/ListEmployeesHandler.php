<?php

declare(strict_types=1);

namespace App\Application\HR\Services\Handlers;

use App\Application\HR\DTOs\EmployeeDTO;
use App\Application\HR\Queries\ListEmployeesQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\HR\Repositories\EmployeeRepository;
use App\Domain\HR\ValueObjects\EmploymentStatus;

final class ListEmployeesHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly EmployeeRepository $employeeRepository,
    ) {}

    /**
     * @return EmployeeDTO[]
     */
    public function handle(Query $query): mixed
    {
        if (! $query instanceof ListEmployeesQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }
        if ($query->departmentId) {
            $employees = $this->employeeRepository->findByDepartment($query->departmentId);
        } elseif ($query->designationId) {
            $employees = $this->employeeRepository->findByDesignation($query->designationId);
        } elseif ($query->status) {
            $employees = $this->employeeRepository->findByStatus(
                $query->tenantId,
                new EmploymentStatus($query->status)
            );
        } elseif ($query->managerId) {
            $employees = $this->employeeRepository->findByManager($query->managerId);
        } else {
            $employees = $this->employeeRepository->findByTenant($query->tenantId);
        }

        // Filter by tenant if not already filtered
        $employees = array_filter($employees, fn ($e) => $e->tenant_id === $query->tenantId);

        // Pagination
        $offset = ($query->page - 1) * $query->perPage;
        $employees = array_slice($employees, $offset, $query->perPage);

        return array_map(fn ($e) => EmployeeDTO::fromEntity($e), $employees);
    }
}

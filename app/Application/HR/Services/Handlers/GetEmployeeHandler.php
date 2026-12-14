<?php

declare(strict_types=1);

namespace App\Application\HR\Services\Handlers;

use App\Application\HR\DTOs\EmployeeDTO;
use App\Application\HR\Queries\GetEmployeeQuery;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\HR\Employee;
use App\Domain\HR\Repositories\EmployeeRepository;
use App\Domain\HR\ValueObjects\EmployeeId;
use App\Domain\Shared\Kernel\EntityNotFoundException;

final class GetEmployeeHandler implements QueryHandler
{
    public function __construct(
        private readonly EmployeeRepository $employeeRepository,
    ) {}

    public function handle(GetEmployeeQuery $query): EmployeeDTO
    {
        $employee = $this->employeeRepository->findByIdOrFail(new EmployeeId($query->employeeId));

        if ($query->tenantId !== $employee->tenant_id) {
            throw new EntityNotFoundException(Employee::class, $query->employeeId);
        }

        return EmployeeDTO::fromEntity($employee);
    }
}

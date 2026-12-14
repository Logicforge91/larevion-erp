<?php

declare(strict_types=1);

namespace App\Application\HR\Services\Handlers;

use App\Application\HR\DTOs\DepartmentDTO;
use App\Application\HR\Queries\GetDepartmentQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\HR\Department;
use App\Domain\HR\Repositories\DepartmentRepository;
use App\Domain\HR\ValueObjects\DepartmentId;
use App\Domain\Shared\Kernel\EntityNotFoundException;

final class GetDepartmentHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly DepartmentRepository $departmentRepository,
    ) {}

    public function handle(Query $query): mixed
    {
        if (! $query instanceof GetDepartmentQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }
        $department = $this->departmentRepository->findByIdOrFail(new DepartmentId($query->departmentId));

        if ($query->tenantId !== $department->tenant_id) {
            throw new EntityNotFoundException(Department::class, $query->departmentId);
        }

        return DepartmentDTO::fromEntity($department);
    }
}

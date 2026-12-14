<?php

declare(strict_types=1);

namespace App\Application\HR\Services\Handlers;

use App\Application\HR\Commands\CreateDepartmentCommand;
use App\Application\HR\DTOs\DepartmentDTO;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\HR\Department;
use App\Domain\HR\Repositories\DepartmentRepository;

final class CreateDepartmentHandler implements CommandHandler
{
    public function __construct(
        private readonly DepartmentRepository $departmentRepository,
    ) {}

    public function handle(CreateDepartmentCommand $command): DepartmentDTO
    {
        $department = Department::create([
            'tenant_id' => $command->tenantId,
            'name' => $command->name,
            'code' => $command->code,
            'description' => $command->description,
            'parent_id' => $command->parentId,
            'head_id' => $command->headId,
            'is_active' => true,
        ]);

        $this->departmentRepository->save($department);

        return DepartmentDTO::fromEntity($department);
    }
}

<?php

declare(strict_types=1);

namespace App\Application\HR\Services\Handlers;

use App\Application\HR\Commands\UpdateDepartmentCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\HR\Repositories\DepartmentRepository;
use App\Domain\HR\ValueObjects\DepartmentId;

final class UpdateDepartmentHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly DepartmentRepository $departmentRepository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof UpdateDepartmentCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
        $department = $this->departmentRepository->findByIdOrFail(new DepartmentId($command->departmentId));

        if ($command->tenantId !== $department->tenant_id) {
            throw new \InvalidArgumentException('Department does not belong to this tenant');
        }

        $department->update([
            'name' => $command->name,
            'code' => $command->code,
            'description' => $command->description,
            'parent_id' => $command->parentId,
            'head_id' => $command->headId,
            'is_active' => $command->isActive,
        ]);

        $this->departmentRepository->save($department);
    }
}

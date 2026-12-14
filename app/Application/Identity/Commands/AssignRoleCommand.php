<?php

declare(strict_types=1);

namespace App\Application\Identity\Commands;

use App\Application\Shared\Kernel\Command;

final readonly class AssignRoleCommand implements Command
{
    public function __construct(
        public string $userId,
        public string $roleName,
        public ?string $tenantId = null,
    ) {}
}

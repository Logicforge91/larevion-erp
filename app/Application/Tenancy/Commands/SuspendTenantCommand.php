<?php

declare(strict_types=1);

namespace App\Application\Tenancy\Commands;

use App\Application\Shared\Kernel\Command;

final readonly class SuspendTenantCommand implements Command
{
    public function __construct(
        public string $tenantId,
        public string $reason = '',
    ) {}
}

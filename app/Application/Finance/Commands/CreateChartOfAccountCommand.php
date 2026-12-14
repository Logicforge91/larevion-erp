<?php

declare(strict_types=1);

namespace App\Application\Finance\Commands;

use App\Application\Shared\Kernel\Command;

final readonly class CreateChartOfAccountCommand implements Command
{
    public function __construct(
        public string $tenantId,
        public string $code,
        public string $name,
        public string $type,
        public string $subType = '',
        public ?string $parentId = null,
        public string $description = '',
    ) {}
}

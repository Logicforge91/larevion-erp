<?php

declare(strict_types=1);

namespace App\Application\Finance\Commands;

use App\Application\Shared\Kernel\Command;

final readonly class CreateFeeStructureCommand implements Command
{
    public function __construct(
        public string $tenantId,
        public string $name,
        public string $code,
        public int $amount,
        public string $frequency = 'monthly',
        public string $applicableFor = 'all',
        public string $description = '',
    ) {}
}

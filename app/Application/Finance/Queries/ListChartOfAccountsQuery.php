<?php

declare(strict_types=1);

namespace App\Application\Finance\Queries;

use App\Application\Shared\Kernel\Query;

final readonly class ListChartOfAccountsQuery implements Query
{
    public function __construct(
        public string $tenantId,
        public ?string $type = null,
    ) {}
}

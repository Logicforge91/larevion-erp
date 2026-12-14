<?php

declare(strict_types=1);

namespace App\Application\Admissions\Queries;

use App\Application\Shared\Kernel\Query;

final readonly class ListAdmissionApplicationsQuery implements Query
{
    public function __construct(
        public string $tenantId,
        public ?string $status = null,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Application\Students\Queries;

use App\Application\Shared\Kernel\Query;

final readonly class ListStudentsQuery implements Query
{
    public function __construct(
        public string $tenantId,
        public ?string $status = null,
        public ?string $classId = null,
        public ?string $sectionId = null,
    ) {}
}

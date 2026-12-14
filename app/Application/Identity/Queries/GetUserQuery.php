<?php

declare(strict_types=1);

namespace App\Application\Identity\Queries;

use App\Application\Shared\Kernel\Query;

final readonly class GetUserQuery implements Query
{
    public function __construct(
        public string $userId,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Application\Identity\Commands;

use App\Application\Shared\Kernel\Command;

final readonly class CreateUserCommand implements Command
{
    public function __construct(
        public string $name,
        public string $email,
        public string $password,
        public ?string $tenantId = null,
    ) {}
}

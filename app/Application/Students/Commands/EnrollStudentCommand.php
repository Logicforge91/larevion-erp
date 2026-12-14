<?php

declare(strict_types=1);

namespace App\Application\Students\Commands;

use App\Application\Shared\Kernel\Command;

final readonly class EnrollStudentCommand implements Command
{
    public function __construct(
        public string $tenantId,
        public string $userId,
        public string $admissionNumber,
        public string $firstName,
        public string $lastName,
        public string $dateOfBirth,
        public string $gender,
        public array $address = [],
        public array $emergencyContacts = [],
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Domain\Library\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class MemberRegistered extends DomainEvent
{
    public function __construct(
        public readonly string $memberId,
        public readonly string $tenantId,
        public readonly string $memberNumber,
        public readonly string $userId,
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly string $memberType,
    ) {}

    public function toArray(): array
    {
        return [
            'member_id' => $this->memberId,
            'tenant_id' => $this->tenantId,
            'member_number' => $this->memberNumber,
            'user_id' => $this->userId,
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
            'member_type' => $this->memberType,
        ];
    }
}
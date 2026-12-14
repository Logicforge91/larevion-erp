<?php

declare(strict_types=1);

namespace App\Application\Identity\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Identity\User;

final class UserDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $email,
        public readonly bool $emailVerified,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            name: $data['name'],
            email: $data['email'],
            emailVerified: $data['email_verified'] ?? false,
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(User $user): self
    {
        return new self(
            id: $user->id,
            name: $user->name,
            email: $user->email->value,
            emailVerified: $user->email_verified,
            createdAt: $user->created_at?->toISOString(),
            updatedAt: $user->updated_at?->toISOString(),
        );
    }
}

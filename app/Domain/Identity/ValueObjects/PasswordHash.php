<?php

declare(strict_types=1);

namespace App\Domain\Identity\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class PasswordHash extends ValueObject
{
    public function __construct(public readonly string $value)
    {
        if (strlen($value) < 60) {
            throw new \InvalidArgumentException('Invalid password hash');
        }
    }

    protected function properties(): array
    {
        return ['value' => $this->value];
    }

    public function __toString(): string
    {
        return $this->value;
    }

    public static function fromPlain(string $plainPassword): self
    {
        return new self(password_hash($plainPassword, PASSWORD_BCRYPT));
    }

    public function verify(string $plainPassword): bool
    {
        return password_verify($plainPassword, $this->value);
    }

    public function needsRehash(): bool
    {
        return password_needs_rehash($this->value, PASSWORD_BCRYPT);
    }
}

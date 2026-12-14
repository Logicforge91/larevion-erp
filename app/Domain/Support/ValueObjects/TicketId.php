<?php

declare(strict_types=1);

namespace App\Domain\Support\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;
use Illuminate\Support\Str;

final class TicketId extends ValueObject
{
    public function __construct(public readonly string $value)
    {
        if (! ctype_digit($value) && ! Str::isUuid($value)) {
            throw new \InvalidArgumentException("Invalid ticket ID: {$value}");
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

    public static function generate(): self
    {
        return new self('0');
    }

    public static function fromString(string $id): self
    {
        return new self($id);
    }
}

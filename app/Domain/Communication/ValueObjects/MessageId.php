<?php

declare(strict_types=1);

namespace App\Domain\Communication\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;
use Illuminate\Support\Str;

final class MessageId extends ValueObject
{
    public function __construct(public readonly string $value)
    {
        if (!Str::isUuid($value)) {
            throw new \InvalidArgumentException("Invalid message ID: {$value}");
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
        return new self(Str::uuid()->toString());
    }

    public static function fromString(string $id): self
    {
        return new self($id);
    }
}
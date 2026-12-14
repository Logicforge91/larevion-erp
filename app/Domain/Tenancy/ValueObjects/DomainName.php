<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;
use Illuminate\Support\Str;

final class DomainName extends ValueObject
{
    public function __construct(public readonly string $value)
    {
        $normalized = Str::lower(trim($value));

        if (! preg_match('/^[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?(\.[a-z]{2,})+$/', $normalized)) {
            throw new \InvalidArgumentException("Invalid domain name: {$value}");
        }

        $this->value = $normalized;
    }

    protected function properties(): array
    {
        return ['value' => $this->value];
    }

    public function __toString(): string
    {
        return $this->value;
    }

    public static function fromString(string $domain): self
    {
        return new self($domain);
    }
}

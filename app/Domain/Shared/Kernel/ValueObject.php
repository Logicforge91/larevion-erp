<?php

declare(strict_types=1);

namespace App\Domain\Shared\Kernel;

use Stringable;

abstract class ValueObject implements Stringable
{
    /**
     * Get the value object's properties for equality comparison.
     *
     * @return array<string, mixed>
     */
    abstract protected function properties(): array;

    /**
     * Check if two value objects are equal.
     */
    public function equals(self $other): bool
    {
        return $this->properties() === $other->properties();
    }

    /**
     * {@inheritDoc}
     */
    public function __toString(): string
    {
        return json_encode($this->properties(), JSON_THROW_ON_ERROR);
    }
}

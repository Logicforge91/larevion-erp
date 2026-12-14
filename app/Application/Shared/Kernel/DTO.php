<?php

declare(strict_types=1);

namespace App\Application\Shared\Kernel;

use Illuminate\Contracts\Support\Arrayable;
use JsonSerializable;

abstract class DTO implements Arrayable, JsonSerializable
{
    /**
     * Create a DTO from an array.
     *
     * @param  array<string, mixed>  $data
     */
    abstract public static function fromArray(array $data): self;

    /**
     * {@inheritDoc}
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }

    /**
     * {@inheritDoc}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}

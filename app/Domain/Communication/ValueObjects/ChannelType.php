<?php

declare(strict_types=1);

namespace App\Domain\Communication\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class ChannelType extends ValueObject
{
    public const IN_APP = 'in_app';
    public const EMAIL = 'email';
    public const SMS = 'sms';
    public const WHATSAPP = 'whatsapp';

    private const VALID_CHANNELS = [
        self::IN_APP,
        self::EMAIL,
        self::SMS,
        self::WHATSAPP,
    ];

    public function __construct(public readonly string $value)
    {
        if (! in_array($value, self::VALID_CHANNELS, true)) {
            throw new \InvalidArgumentException("Invalid channel type: {$value}");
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

    public static function fromString(string $channel): self
    {
        return new self($channel);
    }
}

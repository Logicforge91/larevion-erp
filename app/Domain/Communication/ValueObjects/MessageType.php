<?php

declare(strict_types=1);

namespace App\Domain\Communication\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class MessageType extends ValueObject
{
    public const TEXT = 'text';
    public const IMAGE = 'image';
    public const VIDEO = 'video';
    public const DOCUMENT = 'document';
    public const AUDIO = 'audio';
    public const SYSTEM = 'system';
    public const ANNOUNCEMENT = 'announcement';

    private const VALID_TYPES = [
        self::TEXT,
        self::IMAGE,
        self::VIDEO,
        self::DOCUMENT,
        self::AUDIO,
        self::SYSTEM,
        self::ANNOUNCEMENT,
    ];

    public function __construct(public readonly string $value)
    {
        if (!in_array($value, self::VALID_TYPES, true)) {
            throw new \InvalidArgumentException("Invalid message type: {$value}");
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

    public static function fromString(string $type): self
    {
        return new self($type);
    }

    public function isAttachment(): bool
    {
        return in_array($this->value, [self::IMAGE, self::VIDEO, self::DOCUMENT, self::AUDIO], true);
    }
}
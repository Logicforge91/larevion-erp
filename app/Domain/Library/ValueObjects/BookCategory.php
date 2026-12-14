<?php

declare(strict_types=1);

namespace App\Domain\Library\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class BookCategory extends ValueObject
{
    public const FICTION = 'fiction';
    public const NON_FICTION = 'non_fiction';
    public const TEXTBOOK = 'textbook';
    public const REFERENCE = 'reference';
    public const PERIODICAL = 'periodical';
    public const MAGAZINE = 'magazine';
    public const NEWSPAPER = 'newspaper';
    public const DIGITAL = 'digital';
    public const OTHER = 'other';

    private const VALID_CATEGORIES = [
        self::FICTION,
        self::NON_FICTION,
        self::TEXTBOOK,
        self::REFERENCE,
        self::PERIODICAL,
        self::MAGAZINE,
        self::NEWSPAPER,
        self::DIGITAL,
        self::OTHER,
    ];

    public function __construct(public readonly string $value)
    {
        if (!in_array($value, self::VALID_CATEGORIES, true)) {
            throw new \InvalidArgumentException("Invalid book category: {$value}");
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

    public static function fromString(string $category): self
    {
        return new self($category);
    }
}
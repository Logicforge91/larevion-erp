<?php

declare(strict_types=1);

namespace App\Domain\Support\ValueObjects;

use App\Domain\Shared\Kernel\ValueObject;

final class TicketCategory extends ValueObject
{
    public const GENERAL = 'general';

    public const TECHNICAL = 'technical';

    public const BILLING = 'billing';

    public const ACCOUNT = 'account';

    public const ADMISSIONS = 'admissions';

    public const ACADEMICS = 'academics';

    public const HOSTEL = 'hostel';

    public const TRANSPORT = 'transport';

    public const LIBRARY = 'library';

    public const OTHER = 'other';

    private const VALID_CATEGORIES = [
        self::GENERAL,
        self::TECHNICAL,
        self::BILLING,
        self::ACCOUNT,
        self::ADMISSIONS,
        self::ACADEMICS,
        self::HOSTEL,
        self::TRANSPORT,
        self::LIBRARY,
        self::OTHER,
    ];

    public function __construct(public readonly string $value)
    {
        if (! in_array($value, self::VALID_CATEGORIES, true)) {
            throw new \InvalidArgumentException("Invalid ticket category: {$value}");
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

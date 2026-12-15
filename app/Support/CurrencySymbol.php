<?php

namespace App\Support;

use App\Models\School;

final class CurrencySymbol
{
    public static function forSchool(?School $school): string
    {
        return self::forCode($school?->currency);
    }

    public static function forCode(?string $code): string
    {
        $normalized = strtoupper(trim((string) ($code ?: 'INR')));

        return match ($normalized) {
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            'INR' => '₹',
            default => $normalized !== '' ? $normalized : '₹',
        };
    }
}

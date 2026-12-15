<?php

namespace App\Support;

final class Percentage
{
    public static function of(int|float $numerator, int|float $denominator): ?float
    {
        return $denominator > 0 ? round(($numerator / $denominator) * 100, 1) : null;
    }

    public static function format(int|float $numerator, int|float $denominator): string
    {
        $value = self::of($numerator, $denominator);

        if ($value === null) {
            return '—';
        }

        $formatted = number_format($value, 1);

        return (str_ends_with($formatted, '.0') ? substr($formatted, 0, -2) : $formatted).'%';
    }
}

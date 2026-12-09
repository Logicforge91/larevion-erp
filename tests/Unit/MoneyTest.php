<?php

namespace Tests\Unit;

use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_money_values_are_normalized_to_minor_units_without_float_math(): void
    {
        $this->assertSame(3199900, Money::toMinor('31999.00'));
        $this->assertSame('28999.00', Money::fromMinor(2899900));
        $this->assertSame(2500, Money::percentage(10000, '25.00'));
    }

    public function test_money_rejects_more_than_two_decimal_places(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::toMinor('10.125');
    }
}

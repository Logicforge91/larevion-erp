<?php

namespace Tests\Unit;

use App\CorsOriginPolicy;
use LogicException;
use PHPUnit\Framework\TestCase;

class CorsConfigurationTest extends TestCase
{
    public function test_production_rejects_a_wildcard_origin(): void
    {
        $this->expectException(LogicException::class);

        CorsOriginPolicy::resolve('*', 'production');
    }

    public function test_production_without_an_origin_allowlist_fails_closed(): void
    {
        self::assertSame([], CorsOriginPolicy::resolve(null, 'production'));
    }

    public function test_non_production_keeps_the_local_wildcard_default(): void
    {
        self::assertSame(['*'], CorsOriginPolicy::resolve('', 'local'));
    }

    public function test_explicit_origins_are_trimmed_and_empty_values_are_removed(): void
    {
        self::assertSame(
            ['https://app.example.com', 'https://admin.example.com'],
            CorsOriginPolicy::resolve(' https://app.example.com, ,https://admin.example.com ', 'production'),
        );
    }
}

<?php

namespace Tests\Unit;

use Tests\TestCase;

class TestingEnvironmentSafetyTest extends TestCase
{
    public function test_tests_use_the_dedicated_database_name(): void
    {
        $this->assertSame('testing', app()->environment());
        $this->assertSame('mysql', config('database.default'));
        $this->assertSame('larevion_erp_testing', config('database.connections.mysql.database'));
    }
}

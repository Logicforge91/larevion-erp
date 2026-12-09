<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function signInAs(string $role): static
    {
        return $this->actingAs(User::factory()->make([
            'role' => $role,
            'is_active' => true,
        ]));
    }
}

<?php

namespace Tests\Feature;

use App\Models\Scopes\TenantScope;
use App\Models\User;
use Database\Seeders\DemoCredentialsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoCredentialsSeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The configured demo credentials seed only idempotent user records.
     */
    public function test_configured_demo_credentials_seed_only_users(): void
    {
        $this->seed(DemoCredentialsSeeder::class);

        $credentials = config('portals.demo_credentials');

        $this->assertSame(count($credentials), User::withoutGlobalScope(TenantScope::class)->count());

        foreach ($credentials as $moduleKey => $demoCredentials) {
            $module = config('portals.modules.'.$moduleKey, []);
            $role = is_array($module) ? ($module['role'] ?? $moduleKey) : $moduleKey;
            $user = User::withoutGlobalScope(TenantScope::class)
                ->where('email', $demoCredentials['email'])
                ->first();

            $this->assertNotNull($user);
            $this->assertSame($role, $user->role);
            $this->assertTrue($user->is_active);
            $this->assertNull($user->school_id);
            $this->assertTrue(Hash::check($demoCredentials['password'], $user->password));
        }

        $this->seed(DemoCredentialsSeeder::class);

        $this->assertSame(count($credentials), User::withoutGlobalScope(TenantScope::class)->count());
    }
}

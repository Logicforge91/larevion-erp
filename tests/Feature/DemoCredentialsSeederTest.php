<?php

namespace Tests\Feature;

use App\Models\Scopes\TenantScope;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoCredentialsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_school_admin_credentials_can_sign_in(): void
    {
        $this->seed(DatabaseSeeder::class);
        $credentials = config('portals.demo_credentials.school_admin');

        $response = $this->post(route('school-admin.login.store'), [
            'login' => $credentials['email'],
            'password' => $credentials['password'],
        ]);

        $response->assertRedirect(route('school-admin.dashboard'));
        $this->assertAuthenticatedAs(User::withoutGlobalScope(TenantScope::class)->where('email', $credentials['email'])->firstOrFail());
    }
}

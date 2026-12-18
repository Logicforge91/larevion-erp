<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_admin_can_clear_application_caches_manually(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $kernel = $this->mock(Kernel::class);
        $kernel->shouldReceive('call')
            ->once()
            ->with('app:cache-clear')
            ->andReturn(Command::SUCCESS);

        $this->actingAs($admin)
            ->post(route('super-admin.system-settings.cache.clear'))
            ->assertRedirect()
            ->assertSessionHas('status', 'Application caches cleared successfully.');
    }

    public function test_non_platform_users_cannot_clear_application_caches(): void
    {
        $user = User::factory()->create(['role' => 'school_admin']);

        $this->actingAs($user)
            ->post(route('super-admin.system-settings.cache.clear'))
            ->assertForbidden();
    }
}

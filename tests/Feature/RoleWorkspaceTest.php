<?php

namespace Tests\Feature;

use App\Http\Controllers\VendorController;
use App\Models\School;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('workspaceModules')]
    public function test_signed_in_user_can_open_their_workspace(string $module): void
    {
        $definition = config('portals.modules.'.$module);
        $role = $definition['role'];
        $attributes = ['role' => $role, 'is_active' => true];

        if (in_array($role, ['super_admin', 'vendor'], true)) {
            $user = User::factory()->create($attributes);
            if ($role === 'vendor') {
                Vendor::factory()->for($user)->create();
            }
        } else {
            $tenant = Tenant::query()->create(['name' => 'Workspace School', 'slug' => 'workspace-school', 'status' => 'active']);
            $school = School::factory()->create(['tenant_id' => $tenant->id]);
            $user = User::factory()->create([...$attributes, 'school_id' => $school->id]);
            $user->tenantMemberships()->create(['tenant_id' => $tenant->id, 'role' => $role, 'status' => 'active']);
        }

        $this->actingAs($user)->get(route($definition['home_route']))
            ->assertOk()
            ->assertSee('data-theme-toggle', false)
            ->assertSee("localStorage.getItem('larevion-theme')", false);
    }

    public static function workspaceModules(): iterable
    {
        $portals = require __DIR__.'/../../config/portals.php';
        foreach (array_keys($portals['modules']) as $module) {
            yield $module => [$module];
        }
    }

    public function test_vendor_can_open_configured_workspace_screens(): void
    {
        $vendor = Vendor::factory()->create();
        $this->actingAs($vendor->user);

        foreach (VendorController::screens() as $screen) {
            $this->get(route('vendor.screen', ['screen' => $screen]))->assertOk();
        }
    }

    #[DataProvider('specialistLoginRoutes')]
    public function test_specialist_sign_in_redirects_to_the_role_dashboard(string $role, string $loginRoute, string $homeRoute): void
    {
        $tenant = Tenant::query()->create(['name' => 'Specialist School', 'slug' => 'specialist-school', 'status' => 'active']);
        $school = School::factory()->create(['tenant_id' => $tenant->id]);
        $user = User::factory()->create(['role' => $role, 'school_id' => $school->id]);
        $user->tenantMemberships()->create(['tenant_id' => $tenant->id, 'role' => $role, 'status' => 'active']);

        $this->post(route($loginRoute), [
            'login' => $user->email,
            'password' => 'password',
            'school_slug' => $school->slug,
        ])->assertRedirect(route($homeRoute));

        $this->assertAuthenticatedAs($user);
    }

    public function test_librarian_cannot_open_the_transport_dashboard(): void
    {
        $tenant = Tenant::query()->create(['name' => 'Specialist School', 'slug' => 'specialist-school', 'status' => 'active']);
        $school = School::factory()->create(['tenant_id' => $tenant->id]);
        $user = User::factory()->create(['role' => 'librarian', 'school_id' => $school->id]);
        $user->tenantMemberships()->create(['tenant_id' => $tenant->id, 'role' => 'librarian', 'status' => 'active']);

        $this->actingAs($user)->get(route('transport-manager.portal'))->assertForbidden();
    }

    public static function specialistLoginRoutes(): array
    {
        return [
            'School Owner' => ['school_owner', 'school-owner.login.store', 'school-owner.dashboard'],
            'Librarian' => ['librarian', 'librarian.login.store', 'librarian.portal'],
            'Transport Manager' => ['transport_manager', 'transport-manager.login.store', 'transport-manager.portal'],
            'Legacy shared login' => ['librarian', 'school-admin.login.store', 'librarian.portal'],
        ];
    }
}

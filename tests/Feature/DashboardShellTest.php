<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Models\Vendor;
use App\Support\DashboardShell;
use App\Support\TenantCache;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Phase 3: one retained dashboard shell (layouts.edunexa + DashboardShell)
 * for the unified dashboard and the migrated vendor / marketplace /
 * super-admin pages, plus the web tenant switcher endpoint.
 */
class DashboardShellTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'EduNexa Test Tenant',
            'slug' => 'edunexa-test',
            'status' => 'active',
        ]);
        $this->school = School::forceCreate([
            'name' => 'Greenwood Academy',
            'tenant_id' => $this->tenant->id,
            'slug' => 'greenwood-academy',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($this->tenant);
    }

    private function userFor(string $role): User
    {
        return User::forceCreate([
            'name' => ucfirst(str_replace('_', ' ', $role)).' User',
            'email' => $role.'@example.test',
            'password' => 'password',
            'role' => $role,
            'school_id' => $role === 'super_admin' || $role === 'vendor' ? null : $this->school->id,
            'is_active' => true,
        ]);
    }

    public function test_super_admin_schools_directory_renders_inside_the_unified_shell(): void
    {
        $this->actingAs($this->userFor('super_admin'))
            ->get(route('website.schools', ['workspace' => 'platform']))
            ->assertOk()
            ->assertSee('management-page super-admin-portal schools-directory-page', false)
            ->assertSee('Schools &amp; branches', false)
            ->assertSee('class="main-panel"', false);
    }

    public function test_super_admin_module_renders_inside_the_unified_shell(): void
    {
        $this->actingAs($this->userFor('super_admin'))
            ->get(route('super-admin.module', ['module' => 'tenants']))
            ->assertOk()
            ->assertSee('management-page super-admin-portal super-admin-module-page', false)
            ->assertSee('Tenant workspaces', false)
            ->assertSee('class="main-panel"', false);
    }

    public function test_sidebar_menu_is_keyed_and_renders_the_shell_shortcuts(): void
    {
        $this->actingAs($this->userFor('super_admin'))
            ->get(route('super-admin.module', ['module' => 'tenants']))
            ->assertOk()
            ->assertSee('data-section-key=', false)
            ->assertSee('data-ex-section-toggle', false)
            ->assertSee('data-cc-shortcuts-panel', false)
            ->assertSee('data-cc-palette', false);
    }

    public function test_dashboard_home_has_role_recents_strip_and_accent_hero(): void
    {
        $user = $this->userFor('principal');
        TenantMembership::forceCreate(['tenant_id' => $this->tenant->id, 'user_id' => $user->id, 'role' => 'principal', 'status' => 'active']);

        $this->actingAs($user)
            ->get(route('dashboard', ['workspace' => 'principal']))
            ->assertOk()
            ->assertSee('data-cc-recents', false)
            ->assertSee('--ex-accent:', false)
            ->assertSee('data-cc-open-palette', false);
    }

    public function test_vendor_dashboard_renders_inside_the_unified_shell(): void
    {
        $user = $this->userFor('vendor');
        Vendor::forceCreate([
            'user_id' => $user->id,
            'business_name' => 'Acme Supplies',
            'slug' => 'acme-supplies',
            'email' => $user->email,
            'status' => 'approved',
        ]);

        $this->actingAs($user)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee('erp-2026 vendor-portal vendor-portal--dashboard', false)
            ->assertSee('Acme Supplies', false)
            ->assertSee('class="main-panel"', false);
    }

    public function test_marketplace_renders_inside_the_unified_shell(): void
    {
        $user = $this->userFor('principal');
        TenantMembership::forceCreate(['tenant_id' => $this->tenant->id, 'user_id' => $user->id, 'role' => 'principal', 'status' => 'active']);

        $this->actingAs($user)
            ->get(route('marketplace.home'))
            ->assertOk()
            ->assertSee('erp-2026 marketplace-portal', false)
            ->assertSee('class="marketplace-main-panel"', false);
    }

    public function test_web_tenant_switch_requires_membership_and_updates_the_session(): void
    {
        $other = Tenant::create(['name' => 'Other Tenant', 'slug' => 'other-tenant', 'status' => 'active']);
        $stranger = Tenant::create(['name' => 'Stranger Tenant', 'slug' => 'stranger-tenant', 'status' => 'active']);
        $teacher = $this->userFor('teacher');
        TenantMembership::forceCreate(['tenant_id' => $this->tenant->id, 'user_id' => $teacher->id, 'role' => 'teacher', 'status' => 'active']);
        TenantMembership::forceCreate(['tenant_id' => $other->id, 'user_id' => $teacher->id, 'role' => 'teacher', 'status' => 'active']);

        $this->actingAs($teacher);

        $this->post(route('dashboard.tenant.switch'), ['tenant_id' => $stranger->id])
            ->assertForbidden();

        $this->post(route('dashboard.tenant.switch'), ['tenant_id' => $other->id])
            ->assertRedirect()
            ->assertSessionHas('tenant_id', $other->id);
    }

    public function test_tenant_options_are_cached_per_user_until_forgotten(): void
    {
        $teacher = $this->userFor('teacher');
        TenantMembership::forceCreate(['tenant_id' => $this->tenant->id, 'user_id' => $teacher->id, 'role' => 'teacher', 'status' => 'active']);

        $request = Request::create('/dashboard');
        $request->setUserResolver(fn (): User => $teacher);
        $build = fn (): array => app(DashboardShell::class)->build($request);

        $first = $build();
        $this->assertSame('EduNexa Test Tenant', $first['tenantOptions'][0]['name']);
        $tenantOptionsKey = app(TenantCache::class)->keyForScope('user:'.$teacher->id, 'shell.tenant-options');
        $this->assertTrue(Cache::has($tenantOptionsKey));

        $this->tenant->forceFill(['name' => 'Renamed Tenant'])->save();

        $second = $build();
        $this->assertSame('EduNexa Test Tenant', $second['tenantOptions'][0]['name']);

        app(TenantCache::class)->forgetForScope('user:'.$teacher->id, 'shell.tenant-options');

        $third = $build();
        $this->assertSame('Renamed Tenant', $third['tenantOptions'][0]['name']);
    }

    public function test_platform_school_options_are_cached_until_forgotten(): void
    {
        $superAdmin = $this->userFor('super_admin');

        $request = Request::create('/dashboard');
        $request->setUserResolver(fn (): User => $superAdmin);
        $build = fn (): array => app(DashboardShell::class)->build($request);

        $first = $build();
        $names = collect($first['schoolOptions'])->pluck('name');
        $this->assertTrue($names->contains('Greenwood Academy'));
        $schoolOptionsKey = app(TenantCache::class)->keyForScope('platform', 'shell.school-options');
        $this->assertTrue(Cache::has($schoolOptionsKey));

        $this->school->forceFill(['name' => 'Renamed Greenwood'])->save();

        $second = $build();
        $this->assertTrue(collect($second['schoolOptions'])->pluck('name')->contains('Greenwood Academy'));

        app(TenantCache::class)->forgetForScope('platform', 'shell.school-options');

        $third = $build();
        $this->assertTrue(collect($third['schoolOptions'])->pluck('name')->contains('Renamed Greenwood'));
    }
}

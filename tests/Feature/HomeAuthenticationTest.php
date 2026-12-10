<?php

namespace Tests\Feature;

use App\Models\Scopes\TenantScope;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class HomeAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_home_links_to_the_role_based_authentication_flow(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Your school community,')
            ->assertSee('School Admin')
            ->assertSee(route('teacher.login', [], false), false)
            ->assertDontSee('Super Admin')
            ->assertDontSee('Get started');
    }

    public function test_shared_login_selector_includes_vendor_workspace(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Vendor')
            ->assertSee('data-auth-action="'.route('module.login.store', ['module' => 'vendor']).'"', false);

        $this->get(route('module.login', ['module' => 'vendor']))
            ->assertOk()
            ->assertSee('Vendor')
            ->assertSee('action="'.route('module.login.store', ['module' => 'vendor']).'"', false);

        $this->get(route('vendor.login'))
            ->assertOk()
            ->assertSee('Vendor')
            ->assertSee('action="'.route('module.login.store', ['module' => 'vendor']).'"', false);
    }

    public function test_root_login_uses_automatic_role_resolution_without_a_workspace_dropdown(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('name="module" value="auto"', false)
            ->assertSee('Email address or username')
            ->assertDontSee('data-auth-module', false)
            ->assertDontSee('Workspace module');
    }

    public function test_login_and_registration_entry_points_share_the_module_auth_view(): void
    {
        $this->get(route('login'))->assertOk()->assertViewIs('auth.index');
        $this->get(route('module.login', ['module' => 'teacher']))->assertOk()->assertViewIs('auth.index');
        $this->get(route('register'))->assertOk()->assertViewIs('auth.index');
        $this->get(route('module.register', ['module' => 'parent']))->assertOk()->assertViewIs('auth.index');
        $this->get(route('vendor.login'))->assertOk()->assertViewIs('auth.index');
        $this->get(route('vendor.register'))->assertOk()->assertViewIs('auth.index');
    }

    public function test_registration_selector_exposes_each_registration_workspace_and_vendor_registration(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Create your account')
            ->assertSee(route('module.register', ['module' => 'platform'], false), false)
            ->assertSee(route('module.register', ['module' => 'student'], false), false)
            ->assertSee(route('module.register', ['module' => 'parent'], false), false)
            ->assertSee(route('vendor.register', [], false), false)
            ->assertDontSee('data-auth-module', false)
            ->assertDontSee('Registration options');
    }

    public function test_public_school_website_offers_separate_role_portals(): void
    {
        $response = $this->get(route('school.public'))
            ->assertOk()
            ->assertSee('Portal sign in');

        foreach (['parent', 'student', 'school-admin', 'principal', 'teacher', 'hr', 'accountant', 'vendor'] as $portal) {
            $response->assertSee('href="'.route($portal.'.login', [], false).'"', false);
        }

        $response->assertSee('href="'.route('platform.owner.home').'"', false)
            ->assertSee('Platform owner · Super Admin');
    }

    public function test_school_and_platform_owner_homepages_have_separate_entry_points(): void
    {
        $schoolHome = $this->get(route('home'))
            ->assertOk()
            ->assertSee('Parent portal')
            ->assertSee('Student portal')
            ->assertSee('School Admin')
            ->assertSee('Principal')
            ->assertSee('Teacher')
            ->assertSee('HR')
            ->assertSee('Accountant')
            ->assertSee('Vendor sign in')
            ->assertSee('TEMPORARY PLATFORM ACCESS')
            ->assertSee('Platform Owner / Super Admin')
            ->assertSee('href="'.route('platform.owner.home', [], false).'"', false)
            ->assertDontSee('Super Admin sign in')
            ->assertDontSee('Get started');

        foreach (['parent', 'student', 'school-admin', 'principal', 'teacher', 'hr', 'accountant', 'vendor'] as $portal) {
            $schoolHome->assertSee('href="'.route($portal.'.login', [], false).'"', false);
        }

        $this->get(route('platform.owner.home'))
            ->assertOk()
            ->assertSee('Platform owner workspace')
            ->assertSee('Super Admin sign in')
            ->assertSee('href="'.route('super-admin.login', [], false).'"', false)
            ->assertDontSee('Registration options');
    }

    public function test_vendor_compatibility_login_url_uses_the_locked_vendor_workspace(): void
    {
        $user = User::factory()->create([
            'role' => 'vendor',
            'password' => 'VendorPass123',
        ]);
        Vendor::query()->create([
            'user_id' => $user->id,
            'business_name' => 'North Star Supplies',
            'slug' => 'north-star-supplies',
            'email' => $user->email,
            'status' => 'active',
        ]);

        $this->post(route('vendor.login.store'), [
            'email' => $user->email,
            'password' => 'VendorPass123',
        ])->assertRedirect(route('vendor.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_each_web_module_has_a_locked_login_and_registration_route(): void
    {
        $this->get(route('module.login', ['module' => 'teacher']))
            ->assertOk()
            ->assertSee('Teacher')
            ->assertSee('name="module" value="teacher"', false)
            ->assertDontSee('Choose automatically', false)
            ->assertDontSee('Workspace module', false)
            ->assertDontSee('Change module', false)
            ->assertDontSee('Registration options', false);

        $this->get(route('module.register', ['module' => 'parent']))
            ->assertOk()
            ->assertSee('Parent')
            ->assertSee('name="module" value="parent"', false)
            ->assertSee('(optional)', false)
            ->assertDontSee('Change module', false);

        $this->get(route('module.login', ['module' => 'student']))
            ->assertOk()
            ->assertSee('Demo credentials')
            ->assertSee('student.demo@larevion.test')
            ->assertSee('Student@12345')
            ->assertSee('value="student.demo@larevion.test"', false)
            ->assertSee('value="Student@12345"', false)
            ->assertDontSee('Workspace module', false)
            ->assertDontSee('Change module', false);
    }

    public function test_every_web_module_displays_its_local_demo_credentials(): void
    {
        foreach (array_keys(config('portals.modules')) as $module) {
            $credentials = config('portals.demo_credentials.'.$module);

            $this->get(route('module.login', ['module' => $module]))
                ->assertOk()
                ->assertSee('Demo credentials')
                ->assertSee($credentials['email'])
                ->assertSee($credentials['password']);
        }
    }

    public function test_seeded_demo_credentials_can_sign_in_to_every_web_module(): void
    {
        $this->seed();

        $studentUser = User::withoutGlobalScope(TenantScope::class)->where('email', config('portals.demo_credentials.student.email'))->firstOrFail();
        $parentUser = User::withoutGlobalScope(TenantScope::class)->where('email', config('portals.demo_credentials.parent.email'))->firstOrFail();
        $this->assertDatabaseHas('students', ['user_id' => $studentUser->id, 'admission_number' => 'ADM-001']);
        $this->assertDatabaseHas('guardians', ['user_id' => $parentUser->id]);

        foreach (config('portals.modules') as $module => $moduleConfig) {
            $credentials = config('portals.demo_credentials.'.$module);
            $user = User::withoutGlobalScope(TenantScope::class)->where('email', $credentials['email'])->firstOrFail();

            $this->get(route($moduleConfig['login_route']))
                ->assertOk()
                ->assertSee('action="'.route($moduleConfig['login_route'].'.store', [], false).'"', false)
                ->assertSee('name="module" value="'.$module.'"', false);

            $this->post(route($moduleConfig['login_route'].'.store'), [
                'email' => $credentials['email'],
                'password' => $credentials['password'],
            ])->assertRedirect(route($moduleConfig['route'], [], false));

            $this->assertAuthenticatedAs($user);
            $this->assertTrue(Hash::check($credentials['password'], $user->password));

            $this->post(route('account.logout'))->assertRedirect(route($module === 'platform' ? 'super-admin.login' : 'login', [], false));
        }
    }

    public function test_login_rejects_a_user_from_the_wrong_selected_module(): void
    {
        $user = User::factory()->create(['role' => 'teacher', 'password' => 'TeacherPass123']);

        $this->post(route('login.store'), [
            'module' => 'parent',
            'email' => $user->email,
            'password' => 'TeacherPass123',
        ])->assertRedirect()
            ->assertSessionHasErrors('module');

        $this->assertGuest();
    }

    public function test_super_admin_can_sign_in_from_the_platform_module(): void
    {
        $this->get(route('super-admin.login'))
            ->assertOk()
            ->assertSee('action="'.route('super-admin.login.store').'"', false)
            ->assertSee('name="module" value="platform"', false)
            ->assertDontSee('action="'.route('login.store').'"', false);

        $user = User::factory()->create([
            'role' => 'super_admin',
            'password' => 'PlatformPass123',
        ]);

        $this->post(route('super-admin.login.store'), [
            'module' => 'platform',
            'email' => $user->email,
            'password' => 'PlatformPass123',
        ])->assertRedirect(route('dashboard', [], false));

        $this->assertAuthenticatedAs($user);
    }

    public function test_super_admin_can_register_with_a_platform_invitation(): void
    {
        Notification::fake();
        $token = 'platform-invitation-token';
        DB::table('user_invitations')->insert([
            'email' => 'invited-platform@example.test',
            'role' => 'super_admin',
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDay(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Super Admin');

        $this->post(route('register.store'), [
            'module' => 'platform',
            'invitation_token' => $token,
            'name' => 'Invited Platform Admin',
            'password' => 'PlatformPass123',
            'password_confirmation' => 'PlatformPass123',
        ])->assertRedirect(route('module.login', ['module' => 'platform']))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'email' => 'invited-platform@example.test',
            'role' => 'super_admin',
        ]);
        $this->assertGuest();
    }

    public function test_super_admin_registration_without_an_invitation_is_rejected(): void
    {
        $this->post(route('module.register.store', ['module' => 'platform']), [
            'module' => 'platform',
            'email' => 'platform-without-invitation@example.test',
            'name' => 'Platform Admin',
            'password' => 'PlatformPass123',
            'password_confirmation' => 'PlatformPass123',
        ])->assertRedirect()
            ->assertSessionHasErrors('invitation_token');

        $this->assertDatabaseMissing('users', [
            'email' => 'platform-without-invitation@example.test',
        ]);
        $this->assertGuest();
    }

    public function test_students_and_parents_can_register_without_an_invitation(): void
    {
        Notification::fake();

        foreach (['student', 'parent'] as $module) {
            $email = $module.'-without-invitation@example.test';

            $this->post(route('module.register.store', ['module' => $module]), [
                'module' => $module,
                'email' => $email,
                'name' => ucfirst($module).' Account',
                'password' => 'PortalPass123',
                'password_confirmation' => 'PortalPass123',
            ])->assertRedirect(route('module.login', ['module' => $module]))
                ->assertSessionHas('status');

            $this->assertDatabaseHas('users', [
                'email' => $email,
                'role' => $module,
            ]);
            $this->assertGuest();
        }
    }

    public function test_non_platform_registration_still_requires_an_invitation_token(): void
    {
        $this->post(route('register.store'), [
            'module' => 'teacher',
            'email' => 'teacher-without-invitation@example.test',
            'name' => 'Uninvited Teacher',
            'password' => 'TeacherPass123',
            'password_confirmation' => 'TeacherPass123',
        ])->assertRedirect()
            ->assertSessionHasErrors('invitation_token');

        $this->assertDatabaseMissing('users', [
            'email' => 'teacher-without-invitation@example.test',
        ]);
        $this->assertGuest();
    }

    public function test_an_invitation_registers_the_selected_module_account(): void
    {
        Notification::fake();
        $token = 'teacher-invitation-token';
        DB::table('user_invitations')->insert([
            'email' => 'invited-teacher@example.test',
            'role' => 'teacher',
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDay(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->post(route('register.store'), [
            'module' => 'teacher',
            'invitation_token' => $token,
            'name' => 'Invited Teacher',
            'password' => 'TeacherPass123',
            'password_confirmation' => 'TeacherPass123',
        ])->assertRedirect(route('module.login', ['module' => 'teacher']))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'email' => 'invited-teacher@example.test',
            'role' => 'teacher',
        ]);
        $this->assertGuest();
    }

    public function test_dashboard_is_separate_from_the_public_home(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }
}

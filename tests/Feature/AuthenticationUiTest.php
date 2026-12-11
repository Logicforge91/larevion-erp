<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthenticationUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_exposes_role_and_school_context_controls(): void
    {
        $response = $this->get(route('login'));

        $response
            ->assertOk()
            ->assertSee('Sign in as')
            ->assertSee('School workspace')
            ->assertSee('data-auth-role-select', false)
            ->assertSee('data-school-input', false);
    }

    public function test_registration_screen_does_not_expose_an_invitation_token(): void
    {
        $response = $this->get(route('teacher.register'));

        $response
            ->assertOk()
            ->assertDontSee('Invitation token')
            ->assertDontSee('invitation_token');
    }

    public function test_role_registration_succeeds_without_an_invitation_token(): void
    {
        $tenant = Tenant::query()->create(['name' => 'Registration tenant', 'slug' => 'registration-tenant', 'status' => 'active']);
        $school = School::factory()->create(['tenant_id' => $tenant->id, 'slug' => 'greenwood-academy']);

        $response = $this->post(route('teacher.register.store'), [
            'email' => 'teacher@example.com',
            'name' => 'New Teacher',
            'password' => 'password-password',
            'password_confirmation' => 'password-password',
            'school_slug' => $school->slug,
        ]);

        $response
            ->assertRedirect(route('teacher.login'))
            ->assertSessionHas('status', 'Your account was created. Verify your email before signing in.');
        $this->assertDatabaseHas('users', ['email' => 'teacher@example.com', 'role' => 'teacher']);
        $this->assertDatabaseHas('users', ['email' => 'teacher@example.com', 'school_id' => $school->id]);
        $registeredUser = User::withoutGlobalScope(TenantScope::class)->where('email', 'teacher@example.com')->firstOrFail();
        $this->assertDatabaseHas('tenant_memberships', ['tenant_id' => $tenant->id, 'user_id' => $registeredUser->id, 'status' => 'active']);
    }

    public function test_school_admin_registration_creates_a_school_membership_and_can_open_the_dashboard(): void
    {
        Notification::fake();
        $tenant = Tenant::query()->create(['name' => 'School admin registration tenant', 'slug' => 'school-admin-registration-tenant', 'status' => 'active']);
        $school = School::factory()->create(['tenant_id' => $tenant->id, 'slug' => 'greenwood-academy']);

        $registration = $this->post(route('school-admin.register.store'), [
            'email' => 'school-admin@example.com',
            'name' => 'School Administrator',
            'password' => 'password-password',
            'password_confirmation' => 'password-password',
            'school_slug' => $school->slug,
        ]);

        $registration
            ->assertRedirect(route('school-admin.login'))
            ->assertSessionHas('status', 'Your account was created. Verify your email before signing in.');
        $registeredUser = User::withoutGlobalScope(TenantScope::class)->where('email', 'school-admin@example.com')->firstOrFail();
        Notification::assertSentTo($registeredUser, VerifyEmail::class);
        $this->assertDatabaseHas('users', ['id' => $registeredUser->id, 'role' => 'school_admin', 'school_id' => $school->id]);
        $this->assertDatabaseHas('tenant_memberships', ['tenant_id' => $tenant->id, 'user_id' => $registeredUser->id, 'role' => 'school_admin', 'status' => 'active']);

        $login = $this->post(route('school-admin.login.store'), [
            'login' => $registeredUser->email,
            'password' => 'password-password',
            'school_slug' => $school->slug,
        ]);

        $login->assertRedirect(route('school-admin.dashboard'));
        $this->assertAuthenticatedAs($registeredUser);
    }

    public function test_school_admin_without_a_school_is_rejected_before_workspace_redirect(): void
    {
        $user = User::factory()->create(['role' => 'school_admin', 'school_id' => null]);

        $response = $this->from(route('school-admin.login'))->post(route('school-admin.login.store'), [
            'login' => $user->email,
            'password' => 'password',
        ]);

        $response
            ->assertRedirect(route('school-admin.login'))
            ->assertSessionHasErrors(['login' => 'This account is not assigned to a school workspace. Contact your administrator.']);
        $this->assertGuest();
    }

    public function test_school_slug_scopes_a_role_login_to_the_selected_school(): void
    {
        $tenant = Tenant::query()->create(['name' => 'Login tenant', 'slug' => 'login-tenant', 'status' => 'active']);
        $school = School::factory()->create(['tenant_id' => $tenant->id, 'slug' => 'greenwood-academy']);
        $user = User::factory()->create([
            'school_id' => $school->id,
            'role' => 'school_admin',
            'email' => 'admin@greenwood.test',
        ]);

        $response = $this->post(route('school-admin.login.store'), [
            'login' => $user->email,
            'password' => 'password',
            'school_slug' => $school->slug,
        ]);

        $response->assertRedirect(route('school-admin.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_school_slug_rejects_credentials_from_another_school(): void
    {
        $tenant = Tenant::query()->create(['name' => 'Login isolation tenant', 'slug' => 'login-isolation-tenant', 'status' => 'active']);
        $school = School::factory()->create(['tenant_id' => $tenant->id, 'slug' => 'greenwood-academy']);
        $otherSchool = School::factory()->create(['tenant_id' => $tenant->id, 'slug' => 'lakeside-academy']);
        $user = User::factory()->create([
            'school_id' => $school->id,
            'role' => 'school_admin',
            'email' => 'admin@greenwood.test',
        ]);

        $response = $this->from(route('school-admin.login'))->post(route('school-admin.login.store'), [
            'login' => $user->email,
            'password' => 'password',
            'school_slug' => $otherSchool->slug,
        ]);

        $response->assertRedirect(route('school-admin.login'));
        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }
}

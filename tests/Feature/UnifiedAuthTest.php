<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Models\Vendor;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Phase 2: one authentication module (App\Auth) behind one login entry
 * point for web and API. Roles resolve workspaces after authentication;
 * legacy per-role URLs redirect into the unified boundary with telemetry.
 */
class UnifiedAuthTest extends TestCase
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

    private function userFor(string $role, array $attributes = []): User
    {
        return User::forceCreate(array_merge([
            'name' => ucfirst(str_replace('_', ' ', $role)).' User',
            'email' => $role.'@example.test',
            'password' => 'password',
            'role' => $role,
            'school_id' => $role === 'super_admin' || $role === 'vendor' ? null : $this->school->id,
            'is_active' => true,
        ], $attributes));
    }

    private function vendorUser(): User
    {
        $user = $this->userFor('vendor');
        Vendor::forceCreate([
            'user_id' => $user->id,
            'business_name' => 'Acme Supplies',
            'slug' => 'acme-supplies',
            'email' => $user->email,
            'status' => 'approved',
        ]);

        return $user;
    }

    private function webLogin(User $user, string $module = 'auto'): mixed
    {
        return $this->post('/login', [
            'login' => $user->email,
            'password' => 'password',
            'module' => $module,
        ]);
    }

    private function apiLogin(User $user): array
    {
        return $this->postJson('/api/v1/auth/login', [
            'login' => $user->email,
            'password' => 'password',
        ])->assertOk()->json('data');
    }

    public function test_any_role_signs_in_through_the_single_web_login(): void
    {
        $teacher = $this->userFor('teacher');
        $this->webLogin($teacher)->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($teacher);

        $this->post('/logout')->assertRedirect(route('login', ['module' => 'teacher'], false));
        $this->assertGuest();

        $admin = $this->userFor('super_admin');
        $this->webLogin($admin)->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_requested_workspace_is_only_a_hint_role_resolves_the_workspace(): void
    {
        $teacher = $this->userFor('teacher');

        $this->webLogin($teacher, 'student')
            ->assertRedirect('/dashboard')
            ->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($teacher);

        $this->post('/logout');
        $admin = $this->userFor('super_admin');
        $this->webLogin($admin, 'teacher')->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_vendor_signs_in_through_the_same_login_and_is_logged_out_to_it(): void
    {
        $vendor = $this->vendorUser();

        $this->webLogin($vendor, 'vendor')
            ->assertRedirect(route('vendor.dashboard', [], false));
        $this->assertAuthenticatedAs($vendor);

        $this->post('/logout')
            ->assertRedirect(route('login', ['module' => 'vendor'], false));
        $this->assertGuest();
    }

    public function test_account_state_policy_rejects_disabled_and_unassigned_accounts(): void
    {
        $disabled = $this->userFor('teacher', ['is_active' => false, 'email' => 'disabled@example.test']);
        $this->webLogin($disabled)->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->postJson('/api/v1/auth/login', ['login' => $disabled->email, 'password' => 'password'])
            ->assertStatus(422);

        $unassigned = $this->userFor('teacher', ['email' => 'unassigned@example.test', 'school_id' => null]);
        $this->webLogin($unassigned)->assertSessionHasErrors('login');
        $this->postJson('/api/v1/auth/login', ['login' => $unassigned->email, 'password' => 'password'])
            ->assertStatus(403)
            ->assertJsonPath('success', false);
    }

    public function test_wrong_credentials_are_rejected_once_on_both_channels(): void
    {
        $teacher = $this->userFor('teacher');

        $this->post('/login', ['login' => $teacher->email, 'password' => 'wrong-password', 'module' => 'auto'])
            ->assertSessionHasErrors('login');
        $this->postJson('/api/v1/auth/login', ['login' => $teacher->email, 'password' => 'wrong-password'])
            ->assertStatus(422);
    }

    public function test_legacy_login_urls_redirect_into_the_unified_boundary_with_telemetry(): void
    {
        $this->get('/teacher/login')
            ->assertRedirect(route('login', ['module' => 'teacher'], false));

        $row = DB::table('audit_logs')->where('action', 'auth.compatibility_redirect')->orderByDesc('id')->first();
        $this->assertNotNull($row);
        $this->assertSame('teacher', json_decode((string) $row->metadata, true)['module'] ?? null);
        $this->assertStringContainsString('teacher/login', (string) $row->metadata);

        $teacher = $this->userFor('teacher');
        $this->post('/teacher/login', ['login' => $teacher->email, 'password' => 'password'])
            ->assertRedirect(route('login', ['module' => 'teacher'], false));
        $this->assertGuest();
    }

    public function test_legacy_register_urls_redirect_to_the_unified_register(): void
    {
        $this->get('/vendor/register')
            ->assertRedirect(route('register', ['module' => 'vendor'], false));
        $this->get('/teacher/register')
            ->assertRedirect(route('register', ['module' => 'teacher'], false));

        $this->get('/register?module=teacher')
            ->assertOk()
            ->assertSee('created by invitation', false);
        $this->get('/register?module=vendor')
            ->assertOk()
            ->assertSee('Business name', false);
    }

    public function test_vendor_registration_works_at_the_unified_and_legacy_endpoints(): void
    {
        $payload = [
            'module' => 'vendor',
            'business_name' => 'Gamma Goods',
            'name' => 'Gamma Owner',
            'email' => 'gamma@example.test',
            'phone' => '5550100',
            'password' => 'vendor-pass-123',
            'password_confirmation' => 'vendor-pass-123',
            'terms' => '1',
        ];

        $this->post('/register', $payload)
            ->assertRedirect(route('vendor.dashboard', [], false));
        $this->assertDatabaseHas('vendors', ['business_name' => 'Gamma Goods', 'status' => 'pending']);
        $this->post('/logout');

        $legacy = $payload;
        $legacy['business_name'] = 'Delta Goods';
        $legacy['email'] = 'delta@example.test';
        unset($legacy['module']);
        $this->post('/vendor/register', $legacy)
            ->assertRedirect(route('vendor.dashboard', [], false));
        $this->assertDatabaseHas('vendors', ['business_name' => 'Delta Goods']);
    }

    public function test_api_login_issues_one_token_and_reports_available_workspaces(): void
    {
        $teacher = $this->userFor('teacher');
        $data = $this->apiLogin($teacher);

        $this->assertNotEmpty($data['token']);
        $this->assertSame($this->tenant->id, $data['tenant_id']);
        $this->assertSame('teacher', $data['workspaces'][0]['key']);

        $this->withHeader('Authorization', 'Bearer '.$data['token'])
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('workspaces.0.key', 'teacher')
            ->assertJsonPath('tenant_id', $this->tenant->id)
            ->assertJsonPath('data.email', $teacher->email);
    }

    public function test_api_mfa_challenge_completes_through_the_single_flow(): void
    {
        Notification::fake();
        $teacher = $this->userFor('teacher', ['mfa_enabled' => true]);

        $response = $this->postJson('/api/v1/auth/login', ['login' => $teacher->email, 'password' => 'password'])
            ->assertStatus(202)
            ->assertJsonPath('mfa_required', true);
        $challengeToken = $response->json('challenge_token');
        $this->assertIsString($challengeToken);

        Cache::put('auth:otp:'.$teacher->id, hash('sha256', '424242'), now()->addMinutes(5));

        $data = $this->postJson('/api/v1/auth/verify-otp', ['code' => '424242', 'challenge_token' => $challengeToken])
            ->assertOk()
            ->json('data');
        $this->assertNotEmpty($data['token']);
    }

    public function test_web_mfa_challenge_completes_through_the_single_flow(): void
    {
        Notification::fake();
        $teacher = $this->userFor('teacher', ['mfa_enabled' => true]);

        $this->webLogin($teacher)
            ->assertRedirect(route('auth.challenge', [], false));
        $this->assertGuest();

        Cache::put('auth:otp:'.$teacher->id, hash('sha256', '424242'), now()->addMinutes(5));

        $this->post('/login/challenge/otp', ['code' => '000000'])
            ->assertSessionHasErrors('code');

        $this->post('/login/challenge/otp', ['code' => '424242'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($teacher);
    }

    public function test_logout_and_logout_all_revoke_tokens(): void
    {
        $teacher = $this->userFor('teacher');
        $first = $this->apiLogin($teacher)['token'];
        $second = $this->apiLogin($teacher)['token'];

        $this->withHeader('Authorization', 'Bearer '.$first)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->withHeader('Authorization', 'Bearer '.$first)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);
        $this->withHeader('Authorization', 'Bearer '.$second)
            ->getJson('/api/v1/auth/me')
            ->assertOk();

        $this->withHeader('Authorization', 'Bearer '.$second)
            ->postJson('/api/v1/auth/logout-all')
            ->assertOk();
        $this->withHeader('Authorization', 'Bearer '.$second)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);
    }

    public function test_tenant_is_resolved_for_the_user_and_can_be_switched_for_members_only(): void
    {
        $other = Tenant::create(['name' => 'Other Tenant', 'slug' => 'other-tenant', 'status' => 'active']);
        $stranger = Tenant::create(['name' => 'Stranger Tenant', 'slug' => 'stranger-tenant', 'status' => 'active']);
        $teacher = $this->userFor('teacher');
        TenantMembership::forceCreate(['tenant_id' => $this->tenant->id, 'user_id' => $teacher->id, 'role' => 'teacher', 'status' => 'active']);
        TenantMembership::forceCreate(['tenant_id' => $other->id, 'user_id' => $teacher->id, 'role' => 'teacher', 'status' => 'active']);

        $token = $this->apiLogin($teacher)['token'];

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/switch-tenant', ['tenant_id' => $stranger->id])
            ->assertStatus(403);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/switch-tenant', ['tenant_id' => $other->id])
            ->assertOk()
            ->assertJsonPath('data.tenant', $other->id);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('tenant_id', $other->id);
    }
}

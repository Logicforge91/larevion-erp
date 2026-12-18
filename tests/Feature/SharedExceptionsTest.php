<?php

namespace Tests\Feature;

use App\Auth\MfaChallengeService;
use App\Models\Certificate;
use App\Models\School;
use App\Models\Student;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class SharedExceptionsTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private School $school;

    private User $owner;

    private SubscriptionPlan $plan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Exceptions Tenant',
            'slug' => 'exceptions-tenant',
            'status' => 'active',
        ]);
        $this->school = School::forceCreate([
            'name' => 'Greenwood Academy',
            'slug' => 'exceptions-greenwood',
            'tenant_id' => $this->tenant->id,
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($this->tenant);

        $this->owner = User::forceCreate([
            'name' => 'Olivia Owner',
            'email' => 'owner@example.test',
            'password' => 'password',
            'role' => 'school_owner',
            'school_id' => $this->school->id,
            'is_active' => true,
        ]);
        TenantMembership::forceCreate([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->owner->id,
            'role' => 'school_owner',
            'status' => 'active',
        ]);

        $this->plan = SubscriptionPlan::query()->updateOrCreate(['code' => 'basic'], [
            'name' => 'Starter Plan',
            'description' => 'Everything a small school needs.',
            'monthly_price' => 49900,
            'annual_price' => 499000,
            'currency' => 'INR',
            'trial_days' => 0,
            'is_active' => true,
        ]);
    }

    public function test_invalid_credentials_and_unassigned_school_are_rejected_on_login(): void
    {
        $this->post(route('login.store'), [
            'login' => 'owner@example.test',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('login');

        $unassigned = User::forceCreate([
            'name' => 'Uma Unassigned',
            'email' => 'uma@example.test',
            'password' => 'password',
            'role' => 'teacher',
            'school_id' => null,
            'is_active' => true,
        ]);

        $this->post(route('login.store'), [
            'login' => 'uma@example.test',
            'password' => 'password',
        ])->assertSessionHasErrors(['login' => 'This account is not assigned to a school workspace. Contact your administrator.']);

        $this->assertTrue($unassigned->fresh()->is_active);
    }

    public function test_mfa_recovery_code_completes_the_sign_in_challenge(): void
    {
        $codes = app(MfaChallengeService::class)->enable($this->owner);
        $this->assertCount(8, $codes);
        $this->assertTrue($this->owner->fresh()->mfa_enabled);

        $this->post(route('login.store'), [
            'login' => 'owner@example.test',
            'password' => 'password',
        ])->assertRedirect(route('auth.challenge'));

        $this->get(route('auth.challenge'))
            ->assertOk()
            ->assertSee('Use a recovery code instead')
            ->assertSee('Unused recovery code');

        $this->post(route('auth.challenge.recovery'), ['recovery_code' => $codes[0]])
            ->assertRedirect();

        $this->assertAuthenticated();
        $this->assertNotNull(DB::table('mfa_recovery_codes')->where('user_id', $this->owner->id)->whereNotNull('used_at')->value('used_at'));
    }

    public function test_mfa_enrollment_and_active_sessions_on_security_page(): void
    {
        $this->actingAs($this->owner)
            ->post(route('account.mfa.enable'))
            ->assertRedirect()
            ->assertSessionHas('mfa_recovery_codes');

        $codes = session('mfa_recovery_codes');
        $this->assertCount(8, $codes);
        $this->assertTrue($this->owner->fresh()->mfa_enabled);

        DB::table('sessions')->insert([
            'id' => 'exceptions-session-1',
            'user_id' => $this->owner->id,
            'ip_address' => '203.0.113.10',
            'user_agent' => 'Exceptions Browser',
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);
        $tokenId = DB::table('personal_access_tokens')->insertGetId([
            'user_id' => $this->owner->id,
            'tenant_id' => $this->tenant->id,
            'name' => 'Owner phone',
            'token_hash' => hash('sha256', 'test-token'),
            'last_used_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->owner)
            ->get(route('account.security'))
            ->assertOk()
            ->assertSee($codes[0])
            ->assertSee('203.0.113.10')
            ->assertSee('Owner phone')
            ->assertSee('Sign out everywhere else');

        $this->actingAs($this->owner)
            ->post(route('account.sessions.revoke'), ['session_id' => 'exceptions-session-1'])
            ->assertRedirect()
            ->assertSessionHas('status');
        $this->assertDatabaseMissing('sessions', ['id' => 'exceptions-session-1']);

        $this->actingAs($this->owner)
            ->post(route('account.sessions.revoke'), ['session_id' => 'token-'.$tokenId])
            ->assertRedirect();
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $tokenId]);
    }

    public function test_expired_verification_link_invitation_and_password_reset_states(): void
    {
        $unsignedUrl = route('verification.verify', [
            'id' => $this->owner->id,
            'hash' => sha1($this->owner->getEmailForVerification()),
        ]);

        $this->get($unsignedUrl)
            ->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'You do not have permission to perform this action.');

        $token = 'expired-invitation-token-123456';
        DB::table('user_invitations')->insert([
            'tenant_id' => $this->tenant->id,
            'invited_by' => $this->owner->id,
            'email' => 'expired@example.test',
            'role' => 'teacher',
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->subDay(),
            'created_at' => now()->subDays(8),
            'updated_at' => now()->subDays(8),
        ]);

        $this->get(route('invitations.accept', ['token' => $token]))
            ->assertOk()
            ->assertSee('This invitation is invalid or expired.');

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Send reset link');

        $this->post(route('password.email'), ['email' => 'owner@example.test'])
            ->assertRedirect()
            ->assertSessionHas('status');
        $this->assertStringContainsString('password reset link', (string) session('status'));
    }

    public function test_rate_limit_and_plan_entitlement_errors_render(): void
    {
        Route::get('/__exceptions-test/rate-limited', fn () => abort(429));
        Route::get('/__exceptions-test/entitled', fn () => response('ok'))->middleware('subscription.feature:finance');

        $this->actingAs($this->owner)
            ->get('/__exceptions-test/rate-limited')
            ->assertStatus(429)
            ->assertSee('Too many requests');

        $this->actingAs($this->owner)
            ->get('/__exceptions-test/entitled')
            ->assertForbidden()
            ->assertSee('Permission denied');
    }

    public function test_public_contact_pricing_status_accessibility_and_certificate_pages(): void
    {
        $this->get(route('website.pricing'))
            ->assertOk()
            ->assertSee('Compare plans')
            ->assertSee('Starter Plan');

        $this->post(route('website.contact.store'), [
            'school_name' => 'Greenwood Academy',
            'email' => 'office@example.test',
            'campuses' => 2,
            'requirements' => 'We need admissions and fees.',
        ])
            ->assertRedirect(route('website.contact'))
            ->assertSessionHas('status', 'Your enquiry has been received.');
        $this->assertDatabaseHas('support_tickets', ['category' => 'sales_enquiry']);

        $this->get(route('website.accessibility'))
            ->assertOk()
            ->assertSee('Accessibility at EduNexa');

        $this->get(route('website.status'))
            ->assertOk()
            ->assertSee('System status')
            ->assertSee('Operational');

        $code = 'exceptions-certificate-code-1234567890';
        $student = Student::forceCreate([
            'school_id' => $this->school->id,
            'admission_number' => 'ADM-EXC-1',
            'first_name' => 'Asha',
            'last_name' => 'Student',
            'class_name' => 'Class 6',
            'section' => 'A',
            'status' => 'active',
        ]);
        Certificate::forceCreate([
            'school_id' => $this->school->id,
            'tenant_id' => $this->tenant->id,
            'student_id' => $student->id,
            'certificate_number' => 'CHARACTER-2026-000001',
            'idempotency_key' => 'exceptions-cert-key-1',
            'certificate_type' => 'character',
            'status' => 'issued',
            'verification_hash' => hash('sha256', $code),
            'issued_on' => now()->toDateString(),
            'payload' => ['student_name' => 'Asha Student'],
        ]);

        $this->get(route('certificate.verify', ['code' => $code]))
            ->assertOk()
            ->assertSee('This certificate is valid.')
            ->assertSee('CHARACTER-2026-000001')
            ->assertSee('Asha Student');

        $this->get(route('certificate.verify', ['code' => 'unknown-code']))
            ->assertOk()
            ->assertSee('We could not verify a certificate with this code.');
    }

    public function test_upload_validation_and_shared_dialog_patterns(): void
    {
        $this->post(route('school.register.store'), [
            'name' => 'Riverside School',
            'owner_name' => 'Rahul Owner',
            'owner_email' => 'rahul@riverside.example.test',
            'documents' => [
                ['type' => 'registration', 'file' => UploadedFile::fake()->create('malware.exe', 10, 'application/octet-stream')],
            ],
        ])->assertSessionHasErrors('documents.0.file');

        $palette = Blade::render('<x-ui.command-palette />');
        $this->assertStringContainsString('ui-command-palette', $palette);
        $this->assertStringContainsString('data-cc-palette-list', $palette);

        $path = resource_path('views/operations/index.blade.php');
        $operationsView = file_get_contents($path);
        // Write to temp file for comparison
        file_put_contents(sys_get_temp_dir() . '/test_ops_view.php', $operationsView);
        // Verify temp file
        $tempContent = file_get_contents(sys_get_temp_dir() . '/test_ops_view.php');
        $this->assertEquals($operationsView, $tempContent, 'Temp file should match');
        $this->assertStringContainsString('data-unsaved-form', $operationsView);
        
        // Debug the needle
        $needle = "addEventListener('beforeunload'";
        $pos = strpos($operationsView, $needle);
        file_put_contents(sys_get_temp_dir() . '/test_debug.txt', "pos: " . var_export($pos, true) . "\nneedle: " . $needle . "\nlen: " . strlen($operationsView));
        $this->assertTrue($pos !== false, 'Needle should be found in operationsView: pos=' . var_export($pos, true));
        $this->assertStringContainsString($needle, $operationsView);
        
        $this->assertStringContainsString('data-confirm="Archive this announcement?', $operationsView);

        foreach ([
            'components/app-sidebar.blade.php',
            'components/edunexa/topbar.blade.php',
            'super-admin/partials/header.blade.php',
            'vendor/partials/header.blade.php',
            'marketplace/partials/header.blade.php',
        ] as $header) {
            $this->assertStringContainsString(
                'data-confirm="Sign out of your account?"',
                file_get_contents(resource_path('views/'.$header)),
                $header.' logout form should confirm sign-out.'
            );
        }

        $this->assertTrue(Str::contains(file_get_contents(resource_path('views/operations/index.blade.php')), 'announcements.archive'));
    }
}

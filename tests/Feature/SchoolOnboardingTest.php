<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SchoolOnboardingTest extends TestCase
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
            'name' => 'Onboarding Tenant',
            'slug' => 'onboarding-tenant',
            'status' => 'active',
        ]);
        $this->school = School::forceCreate([
            'name' => 'Greenwood Academy',
            'slug' => 'onboarding-greenwood',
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

    public function test_school_registration_form_renders_and_submits_application(): void
    {
        Storage::fake('local');

        $this->get(route('school.register'))
            ->assertOk()
            ->assertSee('Register your school')
            ->assertSee('Starter Plan')
            ->assertSee('reg-tab-school', false)
            ->assertSee('reg-panel-documents', false)
            ->assertSee('data-en-reg-goto="owner"', false)
            ->assertDontSee('Workspace slug')
            ->assertDontSee('school-slug', false);

        $this->post(route('school.register.store'), [
            'name' => 'Riverside School',
            'slug' => 'riverside-school',
            'address' => '12 River Road',
            'phone' => '9999999999',
            'email' => 'hello@riverside.example.test',
            'plan_id' => $this->plan->id,
            'owner_name' => 'Rahul Owner',
            'owner_email' => 'rahul@riverside.example.test',
            'owner_phone' => '8888888888',
            'documents' => [
                ['type' => 'registration', 'file' => UploadedFile::fake()->create('certificate.pdf', 100, 'application/pdf')],
            ],
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('schools', [
            'name' => 'Riverside School',
            'slug' => 'riverside-school',
            'status' => 'pending',
            'requested_plan_id' => $this->plan->id,
        ]);
        $this->assertDatabaseHas('school_documents', ['document_type' => 'registration']);
    }

    public function test_email_verification_notice_and_web_verification_link(): void
    {
        $unverified = User::forceCreate([
            'name' => 'Una Unverified',
            'email' => 'una@example.test',
            'password' => 'password',
            'role' => 'teacher',
            'school_id' => $this->school->id,
            'is_active' => true,
            'email_verified_at' => null,
        ]);

        $signedUrl = URL::signedRoute('verification.verify', [
            'id' => $unverified->id,
            'hash' => sha1($unverified->getEmailForVerification()),
        ]);

        $this->get($signedUrl)
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertNotNull($unverified->fresh()->email_verified_at);

        $this->actingAs($unverified)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('Your email address has been verified.');
    }

    public function test_invitation_acceptance_page_creates_account_and_signs_in(): void
    {
        $token = 'test-invitation-token-1234567890';
        DB::table('user_invitations')->insert([
            'tenant_id' => $this->tenant->id,
            'invited_by' => $this->owner->id,
            'email' => 'newteacher@example.test',
            'role' => 'teacher',
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDays(7),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->get(route('invitations.accept', ['token' => $token]))
            ->assertOk()
            ->assertSee('Accept your invitation')
            ->assertSee('teacher');

        $this->post(route('invitations.accept.store'), [
            'invitation_token' => 'not-a-real-token',
            'name' => 'New Teacher',
            'password' => 'teacherpassword123',
            'password_confirmation' => 'teacherpassword123',
        ])->assertSessionHasErrors('invitation_token');

        $this->post(route('invitations.accept.store'), [
            'invitation_token' => $token,
            'name' => 'New Teacher',
            'password' => 'teacherpassword123',
            'password_confirmation' => 'teacherpassword123',
        ])->assertRedirect();

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'newteacher@example.test',
            'role' => 'teacher',
            'school_id' => $this->school->id,
        ]);
        $this->assertDatabaseHas('tenant_memberships', [
            'tenant_id' => $this->tenant->id,
            'role' => 'teacher',
            'status' => 'active',
        ]);
        $this->assertNotNull(DB::table('user_invitations')->where('email', 'newteacher@example.test')->value('accepted_at'));
    }

    public function test_school_setup_page_updates_school_profile_and_restricts_roles(): void
    {
        $this->actingAs($this->owner)
            ->get(route('account.school-setup'))
            ->assertOk()
            ->assertSee('School setup')
            ->assertSee('Campus or branch created');

        $this->actingAs($this->owner)
            ->patch(route('account.school-setup.update'), [
                'name' => 'Greenwood Renamed',
                'email' => 'office@greenwood.example.test',
                'phone' => '7777777777',
                'address' => '44 Oak Street',
                'timezone' => 'Asia/Kolkata',
                'currency' => 'INR',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('schools', [
            'id' => $this->school->id,
            'name' => 'Greenwood Renamed',
            'email' => 'office@greenwood.example.test',
            'phone' => '7777777777',
        ]);

        $teacher = User::forceCreate([
            'name' => 'Tom Teacher',
            'email' => 'tom@example.test',
            'password' => 'password',
            'role' => 'teacher',
            'school_id' => $this->school->id,
            'is_active' => true,
        ]);
        TenantMembership::forceCreate([
            'tenant_id' => $this->tenant->id,
            'user_id' => $teacher->id,
            'role' => 'teacher',
            'status' => 'active',
        ]);

        $this->actingAs($teacher)
            ->get(route('account.school-setup'))
            ->assertForbidden();
    }

    public function test_subscription_checkout_page_creates_subscription(): void
    {
        $this->actingAs($this->owner)
            ->get(route('account.subscription'))
            ->assertOk()
            ->assertSee('Starter Plan')
            ->assertSee('Checkout with Starter Plan');

        $this->actingAs($this->owner)
            ->post(route('account.subscription.store'), [
                'plan_id' => $this->plan->id,
                'interval' => 'monthly',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('subscriptions', [
            'tenant_id' => $this->tenant->id,
            'school_id' => $this->school->id,
            'subscription_plan_id' => $this->plan->id,
            'status' => 'incomplete',
        ]);

        $this->actingAs($this->owner)
            ->get(route('account.subscription'))
            ->assertOk()
            ->assertSee('Current subscription')
            ->assertSee('incomplete');
    }
}

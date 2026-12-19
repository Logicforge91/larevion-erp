<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\PaymentGatewayAccount;
use App\Models\School;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\PaymentManagementService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AccountPagesTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private Tenant $otherTenant;

    private School $school;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Account Pages Tenant',
            'slug' => 'account-pages-tenant',
            'status' => 'active',
        ]);
        $this->otherTenant = Tenant::create([
            'name' => 'Second Tenant',
            'slug' => 'account-pages-second',
            'status' => 'active',
        ]);
        $this->school = School::forceCreate([
            'name' => 'Greenwood Academy',
            'tenant_id' => $this->tenant->id,
            'slug' => 'account-greenwood',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($this->tenant);

        $this->user = User::forceCreate([
            'name' => 'Asha Admin',
            'email' => 'asha@example.test',
            'password' => 'password',
            'role' => 'school_admin',
            'school_id' => $this->school->id,
            'is_active' => true,
        ]);
        TenantMembership::forceCreate([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'role' => 'school_admin',
            'status' => 'active',
        ]);
        TenantMembership::forceCreate([
            'tenant_id' => $this->otherTenant->id,
            'user_id' => $this->user->id,
            'role' => 'teacher',
            'status' => 'active',
        ]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('account.profile'))->assertRedirect(route('login'));
        $this->get(route('account.security'))->assertRedirect(route('login'));
        $this->get(route('account.workspaces'))->assertRedirect(route('login'));
        $this->get(route('account.notifications'))->assertRedirect(route('login'));
        $this->get(route('account.preferences'))->assertRedirect(route('login'));
    }

    public function test_profile_page_shows_and_updates_user_details(): void
    {
        $this->actingAs($this->user)
            ->get(route('account.profile'))
            ->assertOk()
            ->assertSee('Asha Admin')
            ->assertSee('asha@example.test')
            ->assertSee('Greenwood Academy');

        $this->actingAs($this->user)
            ->patch(route('account.profile.update'), [
                'name' => 'Asha Sharma',
                'email' => 'asha.sharma@example.test',
                'current_password' => 'password',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $this->user->id,
            'name' => 'Asha Sharma',
            'email' => 'asha.sharma@example.test',
        ]);
    }

    public function test_security_page_updates_password_and_rejects_wrong_current_password(): void
    {
        $this->actingAs($this->user)
            ->get(route('account.security'))
            ->assertOk()
            ->assertSee('Security settings');

        $this->actingAs($this->user)
            ->post(route('account.password.update'), [
                'current_password' => 'wrong-password',
                'password' => 'newpassword123',
                'password_confirmation' => 'newpassword123',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($this->user)
            ->post(route('account.password.update'), [
                'current_password' => 'password',
                'password' => 'newpassword123',
                'password_confirmation' => 'newpassword123',
            ])
            ->assertRedirect();

        $this->assertTrue(Hash::check('newpassword123', $this->user->fresh()->password));
    }

    public function test_workspaces_page_lists_memberships_and_switches_tenant(): void
    {
        $this->actingAs($this->user)
            ->get(route('account.workspaces'))
            ->assertOk()
            ->assertSee('Account Pages Tenant')
            ->assertSee('Second Tenant');

        $this->actingAs($this->user)
            ->post(route('dashboard.tenant.switch'), ['tenant_id' => $this->otherTenant->id])
            ->assertRedirect();

        $this->assertSame($this->otherTenant->id, app(TenantContext::class)->id());
    }

    public function test_notifications_page_lists_and_marks_notifications_read(): void
    {
        $notification = $this->user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\FeeReceiptReady',
            'data' => [
                'title' => 'Fee receipt ready',
                'message' => 'Your fee receipt is available to download.',
            ],
            'read_at' => null,
        ]);

        $this->actingAs($this->user)
            ->get(route('account.notifications'))
            ->assertOk()
            ->assertSee('Fee receipt ready')
            ->assertSee('1 unread');

        $this->actingAs($this->user)
            ->post(route('account.notifications.read', $notification->id))
            ->assertRedirect();

        $this->assertNotNull($notification->fresh()->read_at);

        $this->user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\FeeReceiptReady',
            'data' => ['title' => 'Second notice', 'message' => 'Another update.'],
            'read_at' => null,
        ]);

        $this->actingAs($this->user)
            ->post(route('account.notifications.read-all'))
            ->assertRedirect();

        $this->assertSame(0, $this->user->unreadNotifications()->count());
    }

    public function test_preferences_page_persists_user_preferences(): void
    {
        $this->actingAs($this->user)
            ->get(route('account.preferences'))
            ->assertOk()
            ->assertSee('Preferences');

        $this->actingAs($this->user)
            ->patch(route('account.preferences.update'), [
                'theme' => 'dark',
                'locale' => 'hi',
            ])
            ->assertRedirect();

        $preferences = $this->user->fresh()->preferences;
        $this->assertSame('dark', $preferences['theme']);
        $this->assertSame('hi', $preferences['locale']);
        $this->assertFalse($preferences['email_notifications']);
    }

    public function test_navigation_preferences_are_persisted_per_workspace(): void
    {
        $this->actingAs($this->user)
            ->patchJson(route('account.navigation.update'), [
                'navigation' => [
                    'workspace' => 'school_admin',
                    'pinned' => ['students', 'admissions'],
                    'hidden' => ['library'],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.pinned.0', 'students')
            ->assertJsonPath('data.hidden.0', 'library');

        $preferences = $this->user->fresh()->preferences;
        $this->assertSame(['students', 'admissions'], data_get($preferences, 'navigation.school_admin.pinned'));
        $this->assertSame(['library'], data_get($preferences, 'navigation.school_admin.hidden'));
    }

    public function test_workspace_error_pages_render_for_http_errors(): void
    {
        Route::get('/__account-test/forbidden', fn () => abort(403));
        Route::get('/__account-test/server-error', fn () => abort(500));

        $this->actingAs($this->user)
            ->get('/__account-test/forbidden')
            ->assertForbidden()
            ->assertSee('Permission denied');

        $this->actingAs($this->user)
            ->get('/__account-test/server-error')
            ->assertStatus(500)
            ->assertSee('Internal server error');

        $this->actingAs($this->user)
            ->get('/__account-test/missing-page')
            ->assertNotFound()
            ->assertSee('Page or record not found');
    }

    public function test_workspace_error_pages_render_for_session_conflict_and_maintenance_errors(): void
    {
        Route::get('/__account-test/unauthenticated', fn () => abort(401));
        Route::get('/__account-test/conflict', fn () => abort(409));
        Route::get('/__account-test/session-expired', fn () => abort(419));
        Route::get('/__account-test/workspace-locked', fn () => abort(423));
        Route::get('/__account-test/maintenance', fn () => abort(503));

        $this->actingAs($this->user)
            ->get('/__account-test/unauthenticated')
            ->assertUnauthorized()
            ->assertSee('Sign in required');

        $this->actingAs($this->user)
            ->get('/__account-test/conflict')
            ->assertStatus(409)
            ->assertSee('Conflict');

        $this->actingAs($this->user)
            ->get('/__account-test/session-expired')
            ->assertStatus(419)
            ->assertSee('Session expired');

        $this->actingAs($this->user)
            ->get('/__account-test/workspace-locked')
            ->assertStatus(423)
            ->assertSee('Workspace unavailable');

        $this->actingAs($this->user)
            ->get('/__account-test/maintenance')
            ->assertStatus(503)
            ->assertSee('Service temporarily unavailable');
    }

    public function test_validation_errors_render_for_web_and_return_json_422_for_api_requests(): void
    {
        $this->actingAs($this->user)
            ->patchJson(route('account.preferences.update'), ['theme' => 'neon', 'locale' => 'xx'])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Validation failed.')
            ->assertJsonValidationErrors(['theme', 'locale']);

        $this->actingAs($this->user)
            ->patch(route('account.preferences.update'), ['theme' => 'neon'])
            ->assertRedirect()
            ->assertSessionHasErrors('theme');
    }

    public function test_notifications_empty_state_and_success_flash_render(): void
    {
        $this->actingAs($this->user)
            ->get(route('account.notifications'))
            ->assertOk()
            ->assertSee('No notifications yet.');

        $this->actingAs($this->user)
            ->get(route('account.profile'))
            ->assertOk();

        $this->actingAs($this->user)
            ->followingRedirects()
            ->patch(route('account.profile.update'), [
                'name' => 'Asha Admin',
                'email' => 'asha@example.test',
                'current_password' => 'password',
            ])
            ->assertOk()
            ->assertSee('Profile updated successfully.');
    }

    public function test_disabled_account_is_redirected_with_access_suspended_error(): void
    {
        $disabled = User::forceCreate([
            'name' => 'Disabled Admin',
            'email' => 'disabled@example.test',
            'password' => 'password',
            'role' => 'school_admin',
            'school_id' => $this->school->id,
            'is_active' => false,
        ]);

        $this->actingAs($disabled)
            ->get(route('account.profile'))
            ->assertRedirect()
            ->assertSessionHasErrors(['login' => 'This account has been disabled. Contact your administrator.']);
    }

    public function test_failed_payment_state_can_be_retried_and_conflicts_are_rejected(): void
    {
        $gatewayAccount = PaymentGatewayAccount::forceCreate([
            'school_id' => $this->school->id,
            'account_key' => 'account-pages-gateway',
            'provider' => 'razorpay',
            'display_name' => 'Test Gateway',
            'mode' => 'test',
            'is_active' => true,
        ]);
        $payment = Payment::forceCreate([
            'school_id' => $this->school->id,
            'payment_gateway_account_id' => $gatewayAccount->id,
            'payment_number' => 'PAY-STATE-1',
            'provider' => 'razorpay',
            'payment_method' => 'online',
            'currency' => 'INR',
            'amount_minor' => 118000,
            'status' => 'failed',
            'failure_code' => 'PAYMENT_DECLINED',
            'failure_message' => 'Card declined by issuer.',
            'failed_at' => now(),
        ]);
        $payment->attempts()->create([
            'school_id' => $this->school->id,
            'payment_gateway_account_id' => $gatewayAccount->id,
            'attempt_number' => 1,
            'gateway_order_id' => 'order_failed_1',
            'amount_minor' => 118000,
            'currency' => 'INR',
            'status' => 'failed',
            'failure_code' => 'PAYMENT_DECLINED',
            'failure_message' => 'Card declined by issuer.',
            'started_at' => now()->subHour(),
            'completed_at' => now()->subHour()->addMinutes(2),
        ]);

        $retried = app(PaymentManagementService::class)->retry($this->school, $payment->id, $this->user->id);

        $this->assertSame('pending', $retried->status);
        $this->assertNull($retried->failure_code);
        $this->assertNull($retried->failure_message);
        $this->assertNull($retried->failed_at);
        $this->assertSame(2, $retried->attempts()->count());
        $this->assertSame('created', $retried->attempts()->latest('attempt_number')->value('status'));

        try {
            app(PaymentManagementService::class)->retry($this->school, $payment->id, $this->user->id);
            $this->fail('Retrying a pending payment should conflict.');
        } catch (HttpException $exception) {
            $this->assertSame(409, $exception->getStatusCode());
        }
    }

    public function test_shared_state_components_and_confirmation_dialog_handler_exist(): void
    {
        $emptyState = Blade::render('<x-ui.empty-state title="Nothing here" description="Records will appear here." />');
        $this->assertStringContainsString('ui-empty-state', $emptyState);
        $this->assertStringContainsString('Nothing here', $emptyState);

        $loadingState = Blade::render('<x-ui.loading-state label="Loading payments" :rows="2" />');
        $this->assertStringContainsString('ui-loading-state', $loadingState);
        $this->assertStringContainsString('ui-skeleton', $loadingState);
        $this->assertStringContainsString('Loading payments…', $loadingState);

        $appJs = file_get_contents(resource_path('js/app.js'));
        $this->assertStringContainsString('window.EdunexaUI', $appJs);
        $this->assertStringContainsString("querySelectorAll('form[data-confirm]')", $appJs);
        $this->assertStringContainsString('feedback.confirm', $appJs);
    }
}

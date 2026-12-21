<?php

namespace Tests\Feature;

use App\Jobs\SendNotificationDeliveryJob;
use App\Models\NotificationDeliveryLog;
use App\Models\School;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\NotificationProviderService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantDataIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenantA;

    private Tenant $tenantB;

    private School $schoolA;

    private School $schoolB;

    private User $sharedUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantA = Tenant::factory()->create();
        $this->tenantB = Tenant::factory()->create();
        $this->schoolA = School::factory()->create(['tenant_id' => $this->tenantA->id]);
        $this->schoolB = School::factory()->create(['tenant_id' => $this->tenantB->id]);
        $this->sharedUser = User::forceCreate([
            'name' => 'Shared Workspace User',
            'email' => 'shared-user@example.test',
            'password' => 'password',
            'school_id' => $this->schoolA->id,
            'role' => 'school_admin',
            'is_active' => true,
        ]);

        TenantMembership::forceCreate([
            'tenant_id' => $this->tenantA->id,
            'user_id' => $this->sharedUser->id,
            'role' => 'school_admin',
            'status' => 'active',
        ]);
        TenantMembership::forceCreate([
            'tenant_id' => $this->tenantB->id,
            'user_id' => $this->sharedUser->id,
            'role' => 'school_admin',
            'status' => 'active',
        ]);
    }

    public function test_school_data_is_only_visible_inside_the_active_tenant(): void
    {
        $studentA = Student::factory()->create(['school_id' => $this->schoolA->id]);
        $studentB = Student::factory()->create(['school_id' => $this->schoolB->id]);

        app(TenantContext::class)->set($this->tenantA);

        $this->assertTrue(Student::query()->whereKey($studentA)->exists());
        $this->assertFalse(Student::query()->whereKey($studentB)->exists());
        $this->assertFalse(School::query()->whereKey($this->schoolB)->exists());

        app(TenantContext::class)->set($this->tenantB);

        $this->assertTrue(Student::query()->whereKey($studentB)->exists());
        $this->assertFalse(Student::query()->whereKey($studentA)->exists());
        $this->assertFalse(School::query()->whereKey($this->schoolA)->exists());
    }

    public function test_school_user_cannot_open_another_school_in_the_same_tenant(): void
    {
        $otherSchool = School::factory()->create(['tenant_id' => $this->tenantA->id]);

        app(TenantContext::class)->set($this->tenantA);

        $this->actingAs($this->sharedUser)
            ->getJson('/api/v1/schools/'.$otherSchool->id.'/students')
            ->assertForbidden();
    }

    public function test_tenant_bound_api_cannot_read_or_update_another_tenants_notification(): void
    {
        app(TenantContext::class)->set($this->tenantA);
        $notificationA = $this->sharedUser->notifications()->create([
            'type' => 'tenant-a',
            'data' => ['title' => 'Tenant A notice'],
            'read_at' => null,
        ]);

        app(TenantContext::class)->set($this->tenantB);
        $notificationB = $this->sharedUser->notifications()->create([
            'type' => 'tenant-b',
            'data' => ['title' => 'Tenant B notice'],
            'read_at' => null,
        ]);

        app(TenantContext::class)->clear();

        $token = $this->postJson('/api/v1/auth/login', [
            'login' => $this->sharedUser->email,
            'password' => 'password',
        ])->assertOk()->json('data.token');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/switch-tenant', ['tenant_id' => $this->tenantB->id])
            ->assertOk();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $notificationB->id)
            ->assertJsonMissing(['id' => $notificationA->id]);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/notifications/'.$notificationA->id.'/read')
            ->assertNotFound();
    }

    public function test_notification_delivery_job_cannot_process_a_log_from_another_tenant(): void
    {
        $delivery = NotificationDeliveryLog::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id,
            'school_id' => $this->schoolA->id,
            'user_id' => $this->sharedUser->id,
            'channel' => 'sms',
            'category' => 'general',
            'recipient' => '+94770000000',
            'subject' => 'Tenant A delivery',
            'message' => 'Tenant A message',
            'status' => NotificationDeliveryLog::STATUS_QUEUED,
            'queued_at' => now(),
        ]);

        app(TenantContext::class)->set($this->tenantA);

        (new SendNotificationDeliveryJob($delivery->id, $this->tenantB->id))
            ->handle(app(NotificationProviderService::class));

        $this->assertSame(NotificationDeliveryLog::STATUS_QUEUED, $delivery->fresh()->status);
        $this->assertSame($this->tenantA->id, app(TenantContext::class)->id());
    }
}

<?php

namespace Tests\Feature;

use App\Events\BranchCreated;
use App\Events\SchoolActivated;
use App\Events\SchoolApproved;
use App\Events\SchoolRegistered;
use App\Events\TenantProvisioned;
use App\Models\School;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Notifications\UserInvitationNotification;
use App\Services\InvitationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SchoolManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_school_application_is_pending_until_document_review_and_admin_approval(): void
    {
        Storage::fake('local');
        Notification::fake();
        Event::fake([SchoolRegistered::class, SchoolApproved::class, TenantProvisioned::class]);

        $application = $this->postJson('/platform/schools', [
            'name' => 'Harbor Academy',
            'owner_name' => 'Mira Owner',
            'owner_email' => 'mira@harbor.example',
            'documents' => [['type' => 'registration', 'file' => UploadedFile::fake()->create('registration.pdf', 128, 'application/pdf')]],
        ])->assertCreated()->assertJsonPath('data.status', 'pending');

        $schoolId = $application->json('data.id');
        $school = School::query()->with('documents')->findOrFail($schoolId);
        $this->assertNull($school->tenant_id);
        $this->assertDatabaseHas('school_contacts', ['school_id' => $schoolId, 'email' => 'mira@harbor.example', 'is_primary' => true]);
        Storage::disk('local')->assertExists($school->documents->first()->path);

        $platformAdmin = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($platformAdmin)->postJson('/platform/schools/'.$schoolId.'/documents/'.$school->documents->first()->id.'/review', ['verified' => true])->assertOk();
        $this->actingAs($platformAdmin)->postJson('/platform/schools/'.$schoolId.'/approve')->assertOk()->assertJsonPath('data.status', 'approved');

        $school->refresh();
        $this->assertNotNull($school->tenant_id);
        $this->assertDatabaseHas('tenants', ['id' => $school->tenant_id, 'status' => 'pending_activation']);
        $this->assertDatabaseHas('school_subscriptions', ['school_id' => $schoolId, 'plan_code' => 'starter', 'status' => 'pending_activation']);
        $this->assertDatabaseHas('school_settings', ['school_id' => $schoolId, 'key' => 'profile.name']);
        Notification::assertSentOnDemand(UserInvitationNotification::class);
        Event::assertDispatched(SchoolRegistered::class);
        Event::assertDispatched(SchoolApproved::class);
        Event::assertDispatched(TenantProvisioned::class);
    }

    public function test_owner_invitation_acceptance_activates_the_school_workspace(): void
    {
        Notification::fake();
        Event::fake([SchoolActivated::class]);
        $tenant = Tenant::query()->create(['name' => 'North School', 'slug' => 'north-school', 'status' => 'pending_activation']);
        $school = School::query()->create(['tenant_id' => $tenant->id, 'name' => 'North School', 'slug' => 'north', 'status' => 'approved']);
        DB::table('school_subscriptions')->insert(['school_id' => $school->id, 'tenant_id' => $tenant->id, 'plan_code' => 'starter', 'status' => 'pending_activation', 'created_at' => now(), 'updated_at' => now()]);

        $token = app(InvitationService::class)->invite('owner@north.example', 'school_admin', $tenant->id, null);
        $user = app(InvitationService::class)->accept($token, 'North Owner', 'StrongPassword1234');

        $this->assertSame('active', $tenant->fresh()->status);
        $this->assertSame('active', $school->fresh()->status);
        $this->assertSame($school->id, $user->school_id);
        $this->assertDatabaseHas('tenant_memberships', ['tenant_id' => $tenant->id, 'user_id' => $user->id, 'status' => 'active']);
        $this->assertDatabaseHas('school_subscriptions', ['school_id' => $school->id, 'status' => 'active']);
        Event::assertDispatched(SchoolActivated::class);
    }

    public function test_school_owner_cannot_read_another_tenant_school_by_id(): void
    {
        $tenantA = Tenant::query()->create(['name' => 'A', 'slug' => 'tenant-a']);
        $tenantB = Tenant::query()->create(['name' => 'B', 'slug' => 'tenant-b']);
        $schoolA = School::query()->create(['tenant_id' => $tenantA->id, 'name' => 'A', 'slug' => 'school-a']);
        $schoolB = School::query()->create(['tenant_id' => $tenantB->id, 'name' => 'B', 'slug' => 'school-b']);
        $owner = User::factory()->create(['school_id' => $schoolA->id, 'role' => 'school_admin']);
        TenantMembership::query()->create(['tenant_id' => $tenantA->id, 'user_id' => $owner->id, 'role' => 'school_admin', 'status' => 'active']);

        $this->actingAs($owner)->getJson('/schools/'.$schoolB->id)->assertForbidden();
    }

    public function test_tenant_member_can_create_a_branch_and_dispatch_event(): void
    {
        Event::fake([BranchCreated::class]);
        $tenant = Tenant::query()->create(['name' => 'East School', 'slug' => 'east-school', 'status' => 'active']);
        $school = School::query()->create(['tenant_id' => $tenant->id, 'name' => 'East School', 'slug' => 'east']);
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => 'school_admin']);
        TenantMembership::query()->create(['tenant_id' => $tenant->id, 'user_id' => $admin->id, 'role' => 'school_admin', 'status' => 'active']);

        $response = $this->actingAs($admin)->postJson('/branches', ['name' => 'West Campus', 'code' => 'WEST'])->assertCreated();
        $this->assertDatabaseHas('branches', ['id' => $response->json('data.id'), 'school_id' => $school->id, 'code' => 'WEST']);
        Event::assertDispatched(BranchCreated::class);
    }
}

<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\School;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuditActivityService;
use App\Services\PermissionAuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditActivityTimelineTest extends TestCase
{
    use RefreshDatabase;

    public function test_timeline_records_tenant_and_module_and_supports_filters(): void
    {
        $tenant = Tenant::create(['name' => 'Audit Tenant', 'slug' => 'audit-tenant', 'status' => 'active']);
        $school = School::forceCreate([
            'name' => 'Audit School',
            'tenant_id' => $tenant->id,
            'slug' => 'audit-school',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        $actor = User::factory()->create(['name' => 'Audit Actor', 'school_id' => $school->id]);
        $activities = app(AuditActivityService::class);

        $payment = $activities->recordByIdentifiers($actor->id, 'payment.verified', 'App\\Models\\Payment', 41, [], $school->id, $tenant->id);
        app(PermissionAuditService::class)->record($tenant->id, $actor->id, 'role.updated', ['role_id' => 7]);

        $this->assertDatabaseHas('audit_logs', [
            'id' => $payment->id,
            'tenant_id' => $tenant->id,
            'school_id' => $school->id,
            'user_id' => $actor->id,
            'module' => 'payments',
            'action' => 'payment.verified',
        ]);

        $this->assertCount(1, $activities->query([
            'user_id' => $actor->id,
            'tenant_id' => $tenant->id,
            'module' => 'payments',
            'date_from' => now()->subDay()->toDateString(),
            'date_to' => now()->addDay()->toDateString(),
        ])->get());
        $this->assertSame('role.updated', AuditLog::withoutGlobalScopes()->where('module', 'roles')->value('action'));
    }
}

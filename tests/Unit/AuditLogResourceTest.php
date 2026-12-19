<?php

namespace Tests\Unit;

use App\Http\Resources\AuditLogResource;
use App\Models\AuditLog;
use App\Models\School;
use App\Models\Tenant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Tests\TestCase;

class AuditLogResourceTest extends TestCase
{
    public function test_audit_log_resource_exposes_timeline_fields_and_related_labels(): void
    {
        $log = (new AuditLog)->forceFill([
            'id' => 12,
            'tenant_id' => 4,
            'school_id' => 8,
            'user_id' => 15,
            'module' => 'payments',
            'action' => 'payment.verified',
            'entity_type' => 'App\\Models\\Payment',
            'entity_id' => 41,
            'metadata' => ['amount' => 2500],
            'ip_address' => '127.0.0.1',
            'created_at' => CarbonImmutable::parse('2026-12-19 10:30:00'),
        ]);
        $log->setRelation('tenant', (new Tenant)->forceFill(['id' => 4, 'name' => 'Tenant A']));
        $log->setRelation('school', (new School)->forceFill(['id' => 8, 'name' => 'School A']));
        $log->setRelation('user', (new User)->forceFill(['id' => 15, 'name' => 'Audit User', 'email' => 'audit@example.test']));

        $payload = (new AuditLogResource($log))->resolve(Request::create('/api/v1/platform/audit-logs'));

        $this->assertSame(12, $payload['id']);
        $this->assertSame('payments', $payload['module']);
        $this->assertSame('payment.verified', $payload['action']);
        $this->assertSame(['id' => 4, 'name' => 'Tenant A'], $payload['tenant']);
        $this->assertSame(['id' => 8, 'name' => 'School A'], $payload['school']);
        $this->assertSame(['id' => 15, 'name' => 'Audit User', 'email' => 'audit@example.test'], $payload['user']);
        $this->assertSame('2026-12-19T10:30:00.000000Z', $payload['created_at']);
    }
}

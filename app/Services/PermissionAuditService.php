<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class PermissionAuditService
{
    public function __construct(private readonly AuditActivityService $activities) {}

    public function record(?int $tenantId, ?int $actorId, string $action, array $changes = []): void
    {
        DB::table('role_permission_audits')->insert(['tenant_id' => $tenantId, 'actor_id' => $actorId, 'action' => $action, 'changes' => json_encode($changes, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()]);
        $this->activities->recordByIdentifiers($actorId, $action, null, null, $changes, null, $tenantId);
    }
}

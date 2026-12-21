<?php

namespace App\Services;

use App\Models\RolePermissionAudit;

class PermissionAuditService
{
    public function __construct(private readonly AuditActivityService $activities) {}

    public function record(?int $tenantId, ?int $actorId, string $action, array $changes = []): void
    {
        RolePermissionAudit::query()->create(['tenant_id' => $tenantId, 'actor_id' => $actorId, 'action' => $action, 'changes' => $changes]);
        $this->activities->recordByIdentifiers($actorId, $action, null, null, $changes, null, $tenantId);
    }
}

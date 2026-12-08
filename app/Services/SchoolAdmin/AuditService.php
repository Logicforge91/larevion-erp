<?php

namespace App\Services\SchoolAdmin;

use App\Models\AuditLog;
use App\Models\School;
use Illuminate\Http\Request;

class AuditService
{
    public function __construct(private readonly Request $request)
    {
    }

    public function record(School $school, string $action, ?string $entityType = null, ?int $entityId = null, array $metadata = []): AuditLog
    {
        return AuditLog::create([
            'school_id' => $school->getKey(),
            'user_id' => $this->request->user()?->getAuthIdentifier(),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'metadata' => $metadata,
            'ip_address' => $this->request->ip(),
        ]);
    }
}

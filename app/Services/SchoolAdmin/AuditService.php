<?php

namespace App\Services\SchoolAdmin;

use App\Models\AuditLog;
use App\Models\School;
use App\Services\AuditActivityService;
use Illuminate\Http\Request;

class AuditService
{
    public function __construct(private readonly Request $request, private readonly AuditActivityService $activities) {}

    public function record(School $school, string $action, ?string $entityType = null, ?int $entityId = null, array $metadata = []): AuditLog
    {
        return $this->activities->recordByIdentifiers(
            $this->request->user()?->getAuthIdentifier(),
            $action,
            $entityType,
            $entityId,
            $metadata,
            $school->getKey(),
            $school->tenant_id,
            $this->request->ip(),
        );
    }
}

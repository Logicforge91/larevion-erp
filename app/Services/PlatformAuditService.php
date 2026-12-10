<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class PlatformAuditService
{
    public function record(Request $request, string $action, ?Model $entity = null, array $metadata = []): AuditLog
    {
        $schoolId = $entity?->getAttribute('school_id');

        return AuditLog::withoutGlobalScopes()->create([
            'school_id' => $schoolId,
            'user_id' => $request->user()?->getKey(),
            'action' => $action,
            'entity_type' => $entity ? $entity::class : null,
            'entity_id' => $entity?->getKey(),
            'metadata' => $metadata,
            'ip_address' => $request->ip(),
        ]);
    }
}

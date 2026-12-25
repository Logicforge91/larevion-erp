<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\Request;

class AuthenticationAuditService
{
    /**
     * Record an authentication or account-security event without storing secrets.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function record(string $action, ?User $user = null, ?Request $request = null, array $metadata = []): void
    {
        $request ??= app()->bound('request') ? request() : null;
        $schoolId = $user?->school_id;
        $tenantId = app(TenantContext::class)->id();

        if (! $schoolId && $tenantId) {
            $schoolId = School::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenantId)->orderBy('id')->value('id');
        }

        AuditLog::withoutGlobalScopes()->create([
            'school_id' => $schoolId,
            'user_id' => $user?->getKey(),
            'action' => $action,
            'entity_type' => User::class,
            'entity_id' => $user?->getKey(),
            'metadata' => $metadata === [] ? null : $metadata,
            'ip_address' => $request?->ip(),
        ]);
    }
}

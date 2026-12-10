<?php

namespace App\Services;

use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
            $schoolId = DB::table('schools')->where('tenant_id', $tenantId)->orderBy('id')->value('id');
        }

        DB::table('audit_logs')->insert([
            'school_id' => $schoolId,
            'user_id' => $user?->getKey(),
            'action' => $action,
            'entity_type' => User::class,
            'entity_id' => $user?->getKey(),
            'metadata' => $metadata === [] ? null : json_encode($metadata, JSON_THROW_ON_ERROR),
            'ip_address' => $request?->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}

<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InvitationService
{
    public function invite(string $email, string $role, ?int $tenantId, ?int $invitedBy): string
    {
        $token = Str::random(64);
        DB::table('user_invitations')->insert(['tenant_id' => $tenantId, 'invited_by' => $invitedBy, 'email' => $email, 'role' => $role, 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addDays(7), 'created_at' => now(), 'updated_at' => now()]);

        return $token;
    }
}

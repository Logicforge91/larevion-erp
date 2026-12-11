<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class MfaService
{
    public function __construct(private readonly AuthenticationAuditService $audit) {}

    public function enable(User $user): array
    {
        $codes = [];
        DB::transaction(function () use ($user, &$codes): void {
            DB::table('mfa_recovery_codes')->where('user_id', $user->id)->delete();
            foreach (range(1, 8) as $_) {
                $code = strtoupper(bin2hex(random_bytes(5)));
                $codes[] = $code;
                DB::table('mfa_recovery_codes')->insert(['user_id' => $user->id, 'code_hash' => hash('sha256', $code), 'created_at' => now(), 'updated_at' => now()]);
            }
            $user->forceFill(['mfa_enabled' => true])->save();
        });
        $this->audit->record('auth.mfa.enabled', $user);

        return $codes;
    }

    public function verifyRecoveryCode(User $user, string $code): bool
    {
        $hash = hash('sha256', strtoupper(trim($code)));

        $verified = DB::table('mfa_recovery_codes')
            ->where('user_id', $user->id)
            ->where('code_hash', $hash)
            ->whereNull('used_at')
            ->update(['used_at' => now(), 'updated_at' => now()]) === 1;
        if ($verified) {
            $this->audit->record('auth.mfa.recovery_code_used', $user);
        }

        return $verified;
    }
}

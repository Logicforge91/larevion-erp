<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class MfaService
{
    public function enable(User $user): array
    {
        $codes = [];
        foreach (range(1, 8) as $_) {
            $code = strtoupper(bin2hex(random_bytes(5)));
            $codes[] = $code;
            DB::table('mfa_recovery_codes')->insert(['user_id' => $user->id, 'code_hash' => hash('sha256', $code), 'created_at' => now(), 'updated_at' => now()]);
        }
        $user->forceFill(['mfa_enabled' => true])->save();

        return $codes;
    }

    public function verifyRecoveryCode(User $user, string $code): bool
    {
        $hash = hash('sha256', strtoupper(trim($code)));
        $record = DB::table('mfa_recovery_codes')->where('user_id', $user->id)->where('code_hash', $hash)->whereNull('used_at')->first();
        if (! $record) {
            return false;
        }
        DB::table('mfa_recovery_codes')->where('id', $record->id)->update(['used_at' => now(), 'updated_at' => now()]);

        return true;
    }
}

<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SessionService
{
    public function recordDevice(Request $request, User $user): void
    {
        $key = hash('sha256', (string) $request->userAgent().$request->ip());
        DB::table('user_devices')->updateOrInsert(['user_id' => $user->id, 'device_key' => $key], ['name' => substr((string) $request->userAgent(), 0, 255), 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'last_seen_at' => now(), 'updated_at' => now(), 'created_at' => now()]);
    }

    public function for(User $user): array
    {
        return DB::table('sessions')->where('user_id', $user->id)->orderByDesc('last_activity')->get(['id', 'ip_address', 'user_agent', 'last_activity'])->all();
    }

    public function revoke(User $user, string $id): void
    {
        DB::table('sessions')->where('user_id', $user->id)->where('id', $id)->delete();
    }

    public function revokeOthers(User $user, ?string $currentSession): void
    {
        DB::table('sessions')->where('user_id', $user->id)->when($currentSession, fn ($query) => $query->where('id', '!=', $currentSession))->delete();
        DB::table('personal_access_tokens')->where('user_id', $user->id)->delete();
    }
}

<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class LoginAction
{
    public function attempt(Request $request, string $login, string $password): array
    {
        $recentFailures = DB::table('login_attempts')->where('login', $login)->where('ip_address', $request->ip())->where('successful', false)->where('created_at', '>=', now()->subMinutes(15))->count();
        abort_if($recentFailures >= 10, 429, 'Too many unsuccessful login attempts. Try again later.');
        $user = User::query()->where(fn ($query) => $query->where('email', $login)->orWhere('username', $login))->first();
        $valid = $user && $user->is_active && Hash::check($password, $user->password);
        DB::table('login_attempts')->insert(['login' => $login, 'ip_address' => $request->ip(), 'successful' => (bool) $valid, 'created_at' => now()]);
        abort_unless($valid, 422, 'The supplied credentials are invalid.');
        abort_if(config('auth.require_email_verification') && ! $user->hasVerifiedEmail(), 403, 'Verify your email address before signing in.');

        if ($user->mfa_enabled) {
            app(OtpService::class)->send($user);
            $request->session()->put('auth.pending_user_id', $user->id);

            return ['mfa_required' => true];
        }

        Auth::login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        app(SessionService::class)->recordDevice($request, $user);
        $plainToken = Str::random(64);
        DB::table('personal_access_tokens')->insert(['user_id' => $user->id, 'tenant_id' => $user->school?->tenant_id, 'name' => $request->userAgent() ?: 'API session', 'token_hash' => hash('sha256', $plainToken), 'expires_at' => now()->addDays(30), 'created_at' => now(), 'updated_at' => now()]);

        return ['user' => $user, 'token' => $plainToken];
    }
}

<?php

namespace App\Services;

use App\Models\Scopes\TenantScope;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordResetService
{
    public function send(string $email): string
    {
        $user = User::withoutGlobalScope(TenantScope::class)->where('email', $email)->first();
        if (! $user) {
            return Password::RESET_LINK_SENT;
        }

        $table = config('auth.passwords.users.table');
        $recentToken = DB::table($table)->where('email', $user->getEmailForPasswordReset())
            ->where('created_at', '>=', now()->subSeconds((int) config('auth.passwords.users.throttle', 60)))
            ->exists();
        if ($recentToken) {
            return Password::RESET_THROTTLED;
        }

        $token = Password::broker()->createToken($user);
        $user->sendPasswordResetNotification($token);

        return Password::RESET_LINK_SENT;
    }

    /**
     * @param  array{email:string,token:string,password:string}  $data
     */
    public function reset(array $data): string
    {
        $table = config('auth.passwords.users.table');

        return DB::transaction(function () use ($data, $table): string {
            $user = User::withoutGlobalScope(TenantScope::class)->where('email', $data['email'])->lockForUpdate()->first();
            if (! $user) {
                return Password::INVALID_USER;
            }

            $record = DB::table($table)->where('email', $user->getEmailForPasswordReset())->lockForUpdate()->first();
            if (! $record || now()->subMinutes((int) config('auth.passwords.users.expire', 60))->greaterThan($record->created_at) || ! Hash::check($data['token'], $record->token)) {
                return Password::INVALID_TOKEN;
            }

            $user->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
            DB::table('personal_access_tokens')->where('user_id', $user->id)->delete();
            DB::table($table)->where('email', $user->getEmailForPasswordReset())->delete();
            event(new PasswordReset($user));

            return Password::PASSWORD_RESET;
        });
    }
}

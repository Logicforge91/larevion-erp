<?php

namespace App\Services;

use App\Auth\SessionTokenService;
use App\Models\Scopes\TenantScope;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordResetService
{
    public function __construct(private readonly AuthenticationAuditService $audit) {}

    public function send(string $email): string
    {
        $normalizedEmail = mb_strtolower(trim($email));
        $user = User::withoutGlobalScope(TenantScope::class)->whereRaw('LOWER(email) = ?', [$normalizedEmail])->first();
        if (! $user) {
            $this->audit->record('auth.password_reset.requested', null, null, ['account_found' => false]);

            return Password::RESET_LINK_SENT;
        }

        $table = config('auth.passwords.users.table');
        $recentToken = DB::table($table)->where('email', $user->getEmailForPasswordReset())
            ->where('created_at', '>=', now()->subSeconds((int) config('auth.passwords.users.throttle', 60)))
            ->exists();
        if ($recentToken) {
            $this->audit->record('auth.password_reset.throttled', $user, null);

            return Password::RESET_THROTTLED;
        }

        $token = Password::broker()->createToken($user);
        $user->sendPasswordResetNotification($token);
        $this->audit->record('auth.password_reset.requested', $user, null, ['account_found' => true]);

        return Password::RESET_LINK_SENT;
    }

    /**
     * @param  array{email:string,token:string,password:string}  $data
     */
    public function reset(array $data): string
    {
        $table = config('auth.passwords.users.table');

        return DB::transaction(function () use ($data, $table): string {
            $user = User::withoutGlobalScope(TenantScope::class)->whereRaw('LOWER(email) = ?', [mb_strtolower(trim($data['email']))])->lockForUpdate()->first();
            if (! $user) {
                $this->audit->record('auth.password_reset.failed', null, null, ['reason' => 'invalid_user']);

                return Password::INVALID_USER;
            }

            $record = DB::table($table)->where('email', $user->getEmailForPasswordReset())->lockForUpdate()->first();
            if (! $record || now()->subMinutes((int) config('auth.passwords.users.expire', 60))->greaterThan($record->created_at) || ! Hash::check($data['token'], $record->token)) {
                $this->audit->record('auth.password_reset.failed', $user, null, ['reason' => 'invalid_or_expired_token']);

                return Password::INVALID_TOKEN;
            }

            $user->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
            app(SessionTokenService::class)->revokeAllTokens($user);
            DB::table($table)->where('email', $user->getEmailForPasswordReset())->delete();
            event(new PasswordReset($user));
            $this->audit->record('auth.password_reset.completed', $user, null);

            return Password::PASSWORD_RESET;
        });
    }
}

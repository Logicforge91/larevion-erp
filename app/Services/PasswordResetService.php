<?php

namespace App\Services;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordResetService
{
    public function send(string $email): string
    {
        return Password::sendResetLink(['email' => $email]);
    }

    public function reset(array $data): string
    {
        return Password::reset($data, function ($user, string $password): void {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            DB::table('personal_access_tokens')->where('user_id', $user->id)->delete();
            event(new PasswordReset($user));
        });
    }
}

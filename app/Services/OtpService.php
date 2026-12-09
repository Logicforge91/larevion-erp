<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\LoginOtpNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

class OtpService
{
    public function send(User $user): void
    {
        $code = (string) random_int(100000, 999999);
        Cache::put('auth:otp:'.$user->id, hash('sha256', $code), now()->addMinutes(5));
        Notification::route('mail', $user->email)->notify(new LoginOtpNotification($code));
    }

    public function verify(User $user, string $code): bool
    {
        $key = 'auth:otp:'.$user->id;
        $hash = Cache::get($key);
        if (! is_string($hash) || ! hash_equals($hash, hash('sha256', $code))) {
            return false;
        }
        Cache::forget($key);

        return true;
    }
}

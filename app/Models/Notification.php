<?php

namespace App\Models;

use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;

class Notification extends DatabaseNotification
{
    protected static function booted(): void
    {
        static::creating(function (self $notification): void {
            $notification->id ??= (string) Str::uuid();
        });
    }
}

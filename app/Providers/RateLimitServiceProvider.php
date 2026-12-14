<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class RateLimitServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request): Limit {
            // One login entry point: throttle by credential + IP only, so
            // legacy per-role URLs cannot multiply the allowance.
            $login = $request->input('login', $request->input('email', ''));
            $login = is_string($login) ? Str::transliterate(Str::lower(trim($login))) : '';
            $key = hash('sha256', implode('|', [$login, $request->ip()]));

            return Limit::perMinute(5)->by($key);
        });

        RateLimiter::for('public-enquiries', function (Request $request): Limit {
            $slug = $request->route('slug', 'default');

            return Limit::perMinute(5)->by(hash('sha256', $request->ip().'|'.$slug));
        });
    }
}

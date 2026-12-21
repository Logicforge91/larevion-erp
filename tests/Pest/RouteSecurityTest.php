<?php

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;

it('keeps the public API surface explicit', function (): void {
    $publicRoutes = collect(RouteFacade::getRoutes()->getRoutes())
        ->filter(fn (Route $route): bool => str_starts_with($route->uri(), 'api/v1/'))
        ->filter(function (Route $route): bool {
            $uri = $route->uri();

            return ($uri === 'api/v1/subscription-plans' && in_array('GET', $route->methods(), true))
                || ($uri === 'api/v1/platform/schools' && in_array('POST', $route->methods(), true))
                || $uri === 'api/v1/certificates/{code}/verify'
                || $uri === 'api/v1/payments/webhooks/{provider}'
                || in_array($uri, [
                    'api/v1/auth/register',
                    'api/v1/auth/login',
                    'api/v1/auth/forgot-password',
                    'api/v1/auth/reset-password',
                    'api/v1/auth/verify-otp',
                    'api/v1/auth/mfa/verify',
                    'api/v1/auth/verify-email/{id}/{hash}',
                ], true);
        });

    expect($publicRoutes)->toHaveCount(11);
});

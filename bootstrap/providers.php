<?php

use App\Providers\AppServiceProvider;
use App\Providers\DomainServiceProvider;
use App\Providers\NotificationServiceProvider;
use App\Providers\RateLimitServiceProvider;
use App\Providers\TenantServiceProvider;

return [
    AppServiceProvider::class,
    DomainServiceProvider::class,
    NotificationServiceProvider::class,
    RateLimitServiceProvider::class,
    TenantServiceProvider::class,
];

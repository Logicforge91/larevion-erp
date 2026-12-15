<?php

use App\Providers\AppServiceProvider;
use App\Providers\NotificationServiceProvider;
use App\Providers\QueueMonitoringServiceProvider;
use App\Providers\RateLimitServiceProvider;
use App\Providers\TenantServiceProvider;

return [
    AppServiceProvider::class,
    NotificationServiceProvider::class,
    QueueMonitoringServiceProvider::class,
    RateLimitServiceProvider::class,
    TenantServiceProvider::class,
];

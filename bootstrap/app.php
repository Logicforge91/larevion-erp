<?php

use App\Http\Middleware\AddPerformanceHeaders;
use App\Http\Middleware\AuthenticateAccessToken;
use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\EnsureModulePermission;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\EnsurePlatformAccess;
use App\Http\Middleware\EnsurePlatformPermission;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureSchoolAccess;
use App\Http\Middleware\EnsureSubscriptionFeature;
use App\Http\Middleware\EnsureSubscriptionModule;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\EnsureSupportedApiVersion;
use App\Http\Middleware\EnsureTenantMembershipMiddleware;
use App\Http\Middleware\EnsureVendorAccess;
use App\Http\Middleware\NormalizeApiResponse;
use App\Http\Middleware\RecordPerformanceTelemetry;
use App\Http\Middleware\RequestCorrelationId;
use App\Http\Middleware\ResolveTenantMiddleware;
use App\Http\Middleware\TrackLegacyRouteUsage;
use App\Support\HttpErrorResponse;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: '',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prependToGroup('web', RequestCorrelationId::class);
        $middleware->prependToGroup('api', RequestCorrelationId::class);
        $middleware->appendToGroup('web', AddPerformanceHeaders::class);
        $middleware->appendToGroup('web', RecordPerformanceTelemetry::class);
        $middleware->appendToGroup('web', EnsureActiveAccount::class);
        $middleware->appendToGroup('web', TrackLegacyRouteUsage::class);
        $middleware->appendToGroup('api', EnsureSupportedApiVersion::class);
        $middleware->appendToGroup('api', RecordPerformanceTelemetry::class);
        $middleware->appendToGroup('api', NormalizeApiResponse::class);
        $middleware->appendToGroup('api', 'throttle:api');
        $middleware->prependToPriorityList(AuthenticatesRequests::class, AuthenticateAccessToken::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, EnsureSchoolAccess::class);
        $middleware->alias([
            'vendor.access' => EnsureVendorAccess::class,
            'role' => EnsureRole::class,
            'tenant.resolve' => ResolveTenantMiddleware::class,
            'tenant.member' => EnsureTenantMembershipMiddleware::class,
            'auth.token' => AuthenticateAccessToken::class,
            'platform.access' => EnsurePlatformAccess::class,
            'platform.permission' => EnsurePlatformPermission::class,
            'super.admin' => EnsureSuperAdmin::class,
            'permission' => EnsurePermission::class,
            'module.permission' => EnsureModulePermission::class,
            'subscription.feature' => EnsureSubscriptionFeature::class,
            'subscription.limit' => EnsureSubscriptionFeature::class,
            'subscription.module' => EnsureSubscriptionModule::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['admin_password', 'admin_password_confirmation']);

        $exceptions->dontReportDuplicates();
        $exceptions->report(function (Throwable $exception): bool {
            return ! HttpErrorResponse::report($exception);
        });
        $exceptions->shouldRenderJsonWhen(HttpErrorResponse::wantsJson(...));
        $exceptions->respond(
            fn (Response $response, Throwable $exception, Request $request): Response => HttpErrorResponse::render($response, $exception, $request),
        );
    })->create();

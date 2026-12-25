<?php

namespace App\Http\Middleware;

use App\Services\AuthenticationAuditService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Phase 4 step 1 (instrumentation): records every hit on a deprecated
 * legacy URL so a release of staging/production telemetry can prove the
 * URL is unused before its compatibility redirect is deleted.
 * Emits a `legacy-route.hit` log line and an `auth.compatibility_redirect`
 * audit row (the action the legacy auth controller historically used, so
 * `legacy:telemetry-report` covers both eras).
 */
class TrackLegacyRouteUsage
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->isLegacyUsage($request)) {
            $module = $this->legacyModule($request);
            $metadata = [
                'legacy_uri' => $request->path(),
                'legacy_route' => $request->route()?->getName(),
                'module' => $module,
                'kind' => $this->legacyKind($request),
                'method' => $request->method(),
                'compatibility_redirects' => (bool) config('legacy.compatibility_redirects', false),
            ];

            Log::info('legacy-route.hit', $metadata);

            try {
                app(AuthenticationAuditService::class)->record('auth.compatibility_redirect', $request->user(), $request, $metadata);
            } catch (Throwable $exception) {
                Log::warning('legacy-route.telemetry_failed', ['error' => $exception->getMessage(), ...$metadata]);
            }
        }

        return $next($request);
    }

    private function isLegacyUsage(Request $request): bool
    {
        $path = trim($request->path(), '/');
        $segments = $path === '' ? [] : explode('/', $path);

        if (in_array($path, config('legacy.exact_uris', []), true)) {
            return true;
        }

        foreach (config('legacy.deprecated_path_prefixes', []) as $prefix) {
            if (str_starts_with($path, trim((string) $prefix, '/').'/')) {
                return true;
            }
        }

        return count($segments) === 2
            && in_array($segments[0], config('legacy.auth_prefixes', []), true)
            && in_array($segments[1], config('legacy.auth_suffixes', []), true);
    }

    private function legacyModule(Request $request): ?string
    {
        $segments = explode('/', trim($request->path(), '/'));

        return count($segments) === 2 ? $segments[0] : null;
    }

    private function legacyKind(Request $request): string
    {
        $segments = explode('/', trim($request->path(), '/'));

        return $segments[1] ?? ($segments[0] ?? 'dashboard-alias');
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\AuthenticationAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Compatibility boundary for legacy per-role authentication URLs.
 *
 * Every hit is recorded (audit log + application log) so telemetry can
 * confirm when a legacy URL is no longer used; only then may its route be
 * removed. The user is redirected into the unified authentication entry
 * point with the workspace as a preselection hint.
 */
class LegacyAuthController extends Controller
{
    public function login(Request $request, string $module): RedirectResponse
    {
        $this->record($request, $module, 'login');

        return redirect()->to(route('login', $this->preservedQuery($request, $module), false));
    }

    public function register(Request $request, string $module): RedirectResponse
    {
        $this->record($request, $module, 'register');

        return redirect()->to(route('register', $this->preservedQuery($request, $module), false));
    }

    private function record(Request $request, string $module, string $kind): void
    {
        $metadata = [
            'legacy_uri' => $request->path(),
            'legacy_route' => $request->route()?->getName(),
            'module' => $module,
            'kind' => $kind,
            'method' => $request->method(),
        ];

        Log::info('legacy-auth.redirect', $metadata);

        try {
            app(AuthenticationAuditService::class)->record('auth.compatibility_redirect', $request->user(), $request, $metadata);
        } catch (Throwable $exception) {
            Log::warning('legacy-auth.telemetry_failed', ['error' => $exception->getMessage(), ...$metadata]);
        }
    }

    /**
     * @return array<string, string>
     */
    private function preservedQuery(Request $request, string $module): array
    {
        $query = ['module' => $module];
        foreach (['intended', 'school_slug'] as $key) {
            $value = $request->query($key);
            if (is_string($value) && $value !== '') {
                $query[$key] = $value;
            }
        }

        return $query;
    }
}

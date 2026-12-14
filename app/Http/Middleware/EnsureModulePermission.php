<?php

namespace App\Http\Middleware;

use App\Services\PermissionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModulePermission
{
    /** @var array<string, string> */
    private const MODULE_PERMISSIONS = [
        'admission' => 'admissions.view',
        'admissions' => 'admissions.view',
        'core' => 'dashboard.view',
        'settings' => 'settings.view',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();
        abort_unless($user, 401);

        $permissions = $permissions ?: $this->permissionsFor($request);
        foreach ($permissions as $moduleOrPermission) {
            $permission = str_contains($moduleOrPermission, '.')
                ? $moduleOrPermission
                : self::permissionForModule($moduleOrPermission);
            abort_unless(app(PermissionService::class)->allowsAnyScope($user, $permission), 403, 'Permission denied.');
        }

        return $next($request);
    }

    /**
     * @return list<string>
     */
    private function permissionsFor(Request $request): array
    {
        $module = (string) $request->route('module');
        $screen = (string) $request->route('screen');
        $permissions = [self::permissionForModule($module)];

        if ($module === 'settings') {
            // Roles and Permissions are separate screens with separate
            // permissions; the legacy combined screen maps to Roles (the
            // controller redirects it to the distinct screens).
            $specific = match ($screen) {
                'roles', 'roles-permissions' => 'roles.view',
                'permissions' => 'permissions.view',
                default => null,
            };
            if ($specific !== null) {
                return [$specific];
            }
        }

        return array_values(array_unique($permissions));
    }

    public static function permissionForModule(string $module): string
    {
        return self::MODULE_PERMISSIONS[$module] ?? $module.'.view';
    }
}

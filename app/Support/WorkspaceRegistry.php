<?php

namespace App\Support;

use App\Services\MenuService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkspaceRegistry
{
    /** @return array<string, array<string, mixed>> */
    public static function all(): array
    {
        // The 11 EduNexa ERP workspaces plus the marketplace vendor
        // workspace (same unified sign-in; it is not one of the 11).
        $vendor = config('edunexa.vendor_workspace');

        $workspaces = config('edunexa.workspaces', []);

        return is_array($vendor)
            ? [...$workspaces, 'vendor' => $vendor]
            : $workspaces;
    }

    /** @return array<string, mixed>|null */
    public static function find(string $key): ?array
    {
        return self::edunexaWorkspace($key);
    }

    /** @return array<string, mixed>|null */
    public static function forRole(?string $role): ?array
    {
        return self::edunexaWorkspaceForRole($role);
    }

    /** @return array<string, array<string, mixed>> */
    public static function invitationWorkspaces(): array
    {
        $invitationRoles = config('edunexa.invitation_roles', []);

        return array_intersect_key(self::edunexaWorkspaces(), array_flip($invitationRoles));
    }

    /** @return array<string, array<string, mixed>> */
    public static function publicRegistrationWorkspaces(): array
    {
        return array_filter(self::edunexaWorkspaces(), fn (array $ws) => $ws['public'] ?? false);
    }

    /** @return list<string> */
    public static function invitableRoles(): array
    {
        return array_values(array_unique(array_column(self::invitationWorkspaces(), 'role')));
    }

    /**
     * EduNexa single-dashboard workspaces (config/edunexa.php), keyed by the
     * exact specification keys: platform, school_owner, school_admin,
     * principal, teacher, student, parent, accountant, hr, librarian,
     * transport_manager.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function edunexaWorkspaces(): array
    {
        $workspaces = config('edunexa.workspaces', []);

        foreach ($workspaces as $key => $workspace) {
            $workspace['key'] = $key;
            $workspaces[$key] = $workspace;
        }

        return $workspaces;
    }

    /** @return array<string, mixed>|null */
    public static function edunexaWorkspace(?string $key): ?array
    {
        if ($key === null) {
            return null;
        }

        return self::edunexaWorkspaces()[$key] ?? null;
    }

    /** @return array<string, mixed>|null */
    public static function edunexaWorkspaceForRole(?string $role): ?array
    {
        if ($role === null) {
            return null;
        }

        foreach (self::edunexaWorkspaces() as $key => $workspace) {
            if (($workspace['role'] ?? null) === $role) {
                return $workspace;
            }
        }

        return null;
    }

    /** @return string|null EduNexa workspace key for a stored user role. */
    public static function edunexaKeyForRole(?string $role): ?string
    {
        if ($role === null) {
            return null;
        }

        foreach (self::edunexaWorkspaces() as $key => $workspace) {
            if (($workspace['role'] ?? null) === $role) {
                return $key;
            }
        }

        return null;
    }

    /** @return list<string> The 11 EduNexa workspace keys, in display order. */
    public static function edunexaKeys(): array
    {
        return array_keys(config('edunexa.workspaces', []));
    }

    public static function composeLayout(View $view): void
    {
        $data = $view->getData();
        if (isset($data['shell']) || isset($data['nav'])) {
            return;
        }
        $shell = app(DashboardShell::class)->build(request());
        abort_unless($shell['workspace'] !== null, 403);
        // Fill only missing variables: explicit controller data (e.g. a
        // page-specific school) always wins over shell defaults.
        $view->with(array_diff_key(DashboardShell::flatten($shell), $data));
    }

    /**
     * @param  array<string, mixed>  $workspace
     * @return array{nav: array, quickActions: array}
     */
    public static function navigation(array $workspace, Request $request): array
    {
        $menuService = app(MenuService::class);

        return $menuService->getWorkspaceNavigation($workspace['role'], $request);
    }
}

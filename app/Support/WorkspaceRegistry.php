<?php

namespace App\Support;

use App\Models\School;
use App\Models\User;
use App\Services\ConfigurationService;
use App\Services\MenuService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkspaceRegistry
{
    private static function config(): ConfigurationService
    {
        return app(ConfigurationService::class);
    }

    /** @return array<string, array<string, mixed>> */
    public static function all(): array
    {
        // The 11 EduNexa ERP workspaces plus the marketplace vendor
        // workspace (same unified sign-in; it is not one of the 11).
        $vendor = self::config()->vendorWorkspace();

        $workspaces = self::config()->workspaces();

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
        $invitationRoles = self::config()->invitationRoles();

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
        $workspaces = self::config()->workspaces();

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
        return array_keys(self::config()->workspaces());
    }

    /** Canonical workspace key for a user: EduNexa key, `vendor`, or null. */
    public static function workspaceKeyForUser(?User $user): ?string
    {
        if ($user === null) {
            return null;
        }

        return self::edunexaKeyForRole($user->role)
            ?? ($user->role === 'vendor' ? 'vendor' : null);
    }

    public static function isKnownWorkspaceKey(?string $key): bool
    {
        return $key !== null && ($key === 'vendor' || in_array($key, self::edunexaKeys(), true));
    }

    /**
     * Canonical dashboard URL for a workspace key:
     * `/dashboard?workspace=<key>` for the 11 EduNexa workspaces and
     * `/vendor?workspace=vendor` for the vendor workspace. Extra query
     * values (e.g. `school_id`) are preserved after the workspace param.
     *
     * @param  array<string, mixed>  $query
     */
    public static function dashboardUrl(?string $workspaceKey, array $query = []): string
    {
        unset($query['workspace']);

        if ($workspaceKey === 'vendor') {
            return route('vendor.dashboard', ['workspace' => 'vendor', ...$query], false);
        }

        if ($workspaceKey !== null && in_array($workspaceKey, self::edunexaKeys(), true)) {
            return route('dashboard', ['workspace' => $workspaceKey, ...$query], false);
        }

        return route('dashboard', $query, false);
    }

    /** @param  array<string, mixed>  $query */
    public static function dashboardUrlForUser(?User $user, array $query = []): string
    {
        return self::dashboardUrl(self::workspaceKeyForUser($user), $query);
    }

    /** @param  array<string, mixed>  $query */
    public static function dashboardUrlForCurrentUser(array $query = []): string
    {
        return self::dashboardUrlForUser(auth()->user(), $query);
    }

    public static function composeLayout(View $view): void
    {
        $data = $view->getData();
        if (isset($data['shell']) || isset($data['nav'])) {
            return;
        }
        $options = [];
        if (filled($data['activeSidebarKey'] ?? null)) {
            $options['activeKey'] = $data['activeSidebarKey'];
        }
        if ($data['school'] instanceof School) {
            $options['school'] = $data['school'];
        }

        if (is_array($data['breadcrumbs'] ?? null)) {
            $options['breadcrumbs'] = $data['breadcrumbs'];
        } elseif (filled($data['module'] ?? null) && is_array($data['screenConfig'] ?? null)) {
            $workspaceKey = self::workspaceKeyForUser(request()->user());
            $workspace = self::edunexaWorkspace($workspaceKey);
            $dashboardUrl = self::dashboardUrlForCurrentUser();
            $options['breadcrumbs'] = [
                ['label' => $workspace['label'] ?? 'Workspace', 'href' => $dashboardUrl],
                ['label' => data_get($data, 'moduleConfig.label', ucfirst((string) $data['module']))],
                ['label' => $data['screenConfig']['title'] ?? ucfirst((string) ($data['screen'] ?? 'Details'))],
            ];
        }

        $shell = app(DashboardShell::class)->build(request(), $options);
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

<?php

namespace App\Auth;

use App\Http\Controllers\OperationsController;
use App\Models\Scopes\TenantScope;
use App\Models\TenantMembership;
use App\Models\User;
use App\Models\UserRole;
use App\Support\WorkspaceRegistry;

/**
 * The one role -> workspace resolver, used after authentication.
 *
 * Authentication never branches on the requested workspace: the signed-in
 * user's role (plus any tenant role assignments) determines which
 * workspaces are available and where the user lands. Grant checks
 * themselves stay in the single PermissionService engine; this resolver
 * only maps roles to workspaces and post-login destinations.
 */
class WorkspaceResolver
{
    public function __construct(private readonly TenantResolutionService $tenants) {}

    /** @return array<string, mixed>|null */
    public function workspaceForRole(?string $role): ?array
    {
        if ($role === null) {
            return null;
        }
        foreach (WorkspaceRegistry::all() as $key => $workspace) {
            if (($workspace['role'] ?? null) === $role) {
                return [...$workspace, 'key' => $workspace['key'] ?? $key];
            }
        }

        return null;
    }

    public function keyForRole(?string $role): ?string
    {
        $workspace = $this->workspaceForRole($role);

        return $workspace['key'] ?? null;
    }

    /** @return array<string, mixed>|null */
    public function primaryWorkspaceFor(User $user): ?array
    {
        return $this->workspaceForRole($user->role);
    }

    /**
     * Every workspace this account may open: its primary role workspace,
     * workspaces implied by tenant role assignments, and the vendor
     * workspace when a vendor profile exists.
     *
     * @return list<array{key: string, label: string, role: string}>
     */
    public function workspacesFor(User $user): array
    {
        $workspaces = [];
        $primary = $this->primaryWorkspaceFor($user);
        if ($primary) {
            $workspaces[$primary['key']] = $this->summarise($primary);
        }

        $tenantId = $this->tenants->tenantIdForUser($user);
        if ($tenantId) {
            $slugs = UserRole::withoutGlobalScope(TenantScope::class)
                ->with('role')
                ->where('tenant_id', $tenantId)
                ->where('user_id', $user->getKey())
                ->get()
                ->pluck('role.slug')
                ->merge(TenantMembership::withoutGlobalScope(TenantScope::class)
                    ->where('tenant_id', $tenantId)
                    ->where('user_id', $user->getKey())
                    ->where('status', 'active')
                    ->pluck('role'))
                ->unique()
                ->values();
            foreach ($slugs as $slug) {
                $workspace = $this->workspaceForRole((string) $slug);
                if ($workspace) {
                    $workspaces[$workspace['key']] = $this->summarise($workspace);
                }
            }
        }

        if ($user->role === 'vendor' && $user->vendor()->exists() && ! isset($workspaces['vendor'])) {
            $vendor = WorkspaceRegistry::all()['vendor'] ?? null;
            if ($vendor) {
                $workspaces['vendor'] = $this->summarise([...$vendor, 'key' => 'vendor']);
            }
        }

        return array_values($workspaces);
    }

    public function destinationFor(User $user): string
    {
        // Canonical post-login landing: /dashboard?workspace=<own key>
        // (vendor: /vendor?workspace=vendor).
        $key = WorkspaceRegistry::workspaceKeyForUser($user);
        if ($key !== null) {
            return WorkspaceRegistry::dashboardUrl($key);
        }

        $homeRoute = $this->workspaceForRole($user->role)['home_route'] ?? 'dashboard';

        return route($homeRoute, [], false);
    }

    public function loginUrl(?string $moduleKey = null): string
    {
        $key = $moduleKey && isset(WorkspaceRegistry::all()[$moduleKey]) ? $moduleKey : null;

        return route('login', $key ? ['module' => $key] : [], false);
    }

    public function loginUrlForRole(?string $role): string
    {
        return $this->loginUrl($this->keyForRole($role));
    }

    public function userCanAccessPath(User $user, string $path): bool
    {
        $role = (string) $user->role;
        if ($role === 'super_admin') {
            return true;
        }

        $allowedPrefixes = ['/dashboard'];
        $workspacePath = $this->workspaceForRole($role)['path'] ?? null;
        if (filled($workspacePath)) {
            $allowedPrefixes[] = '/'.trim($workspacePath, '/');
        }
        if ($workspacePath === 'workspace') {
            // School-workspace URLs are clean resource paths now
            // (/students?workspace=school_admin, not /workspace/modules/…):
            // allow the school module segments (legacy /workspace prefix
            // above still covers old intended URLs, which 301 onward).
            $segments = array_unique([
                ...OperationsController::modules(),
                'academics', 'admissions', 'attendance', 'documents', 'examinations',
                'finance', 'guardians', 'onboarding-tasks', 'students', 'timetable',
            ]);
            foreach ($segments as $segment) {
                $allowedPrefixes[] = '/'.$segment;
            }
        }
        if ($role !== 'student') {
            $allowedPrefixes[] = '/marketplace';
        }

        if (str_starts_with($path, '/marketplace') && ! $user->school_id) {
            return false;
        }

        foreach ($allowedPrefixes as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $workspace
     * @return array{key: string, label: string, role: string}
     */
    private function summarise(array $workspace): array
    {
        return [
            'key' => (string) $workspace['key'],
            'label' => (string) ($workspace['label'] ?? $workspace['key']),
            'role' => (string) ($workspace['role'] ?? ''),
        ];
    }
}

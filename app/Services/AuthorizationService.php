<?php

namespace App\Services;

use App\Http\Controllers\OperationsController;
use App\Http\Controllers\SuperAdminController;
use App\Models\User;
use App\Support\WorkspaceRegistry;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;

class AuthorizationService
{
    public function __construct(
        private readonly PermissionService $permissions,
        private readonly SuperAdminService $superAdmins,
    ) {}

    public function isSuperAdmin(?User $user): bool
    {
        return $this->superAdmins->isSuperAdmin($user);
    }

    public function hasPlatformAccess(?User $user): bool
    {
        return $this->permissions->hasPlatformAccess($user);
    }

    public function allowsPlatform(?User $user, string $permission): bool
    {
        return $user !== null
            && $this->hasPlatformAccess($user)
            && $this->permissions->allowsPlatformPermission($user, $permission);
    }

    public function canUseWorkspace(User $user, string $workspaceKey): bool
    {
        if ($workspaceKey === 'platform') {
            return $this->hasPlatformAccess($user);
        }

        $workspace = WorkspaceRegistry::edunexaWorkspace($workspaceKey);

        return is_array($workspace)
            && is_string($workspace['role'] ?? null)
            && $this->permissions->hasRoleForTenant($user, $workspace['role']);
    }

    /** @return list<string> */
    public function platformModulePermissions(string $module, ?Request $request = null): array
    {
        return match ($module) {
            'dashboard' => ['platform.analytics.view'],
            'create-school' => ['platform.schools.view', 'platform.schools.create'],
            'schools', 'school-details', 'branches', 'school-approvals' => ['platform.schools.view'],
            'tenants' => ['platform.tenants.view'],
            'plans' => ['platform.plans.view'],
            'subscriptions' => ['platform.subscriptions.view'],
            'invoices', 'transactions', 'refunds' => ['platform.billing.view'],
            'coupons' => ['platform.coupons.view'],
            'vendors', 'vendor-approvals' => ['platform.vendors.view'],
            'categories', 'commissions', 'settlements', 'products', 'orders', 'returns' => ['platform.marketplace.manage'],
            'users' => [$request?->query('role') === 'school_owner' ? 'platform.school_owners.manage' : 'platform.users.view'],
            'roles' => ['roles.view'],
            'permissions' => ['permissions.view'],
            'roles-permissions' => ['roles.view'],
            'approval-workflows' => ['platform.approvals.view'],
            'support-tickets' => ['platform.support_tickets.view'],
            'notifications' => ['platform.notifications.view'],
            'reports' => ['platform.reports_analytics.view'],
            'audit-logs' => ['platform.audit_logs.view'],
            'system-settings', 'settings' => ['platform.system_settings.manage'],
            default => [],
        };
    }

    public function isPlatformModuleRequest(Request $request): bool
    {
        $module = (string) $request->route('module');
        if (! in_array($module, SuperAdminController::modules(), true)) {
            return false;
        }

        $workspace = $request->query('workspace');

        return ! in_array($module, OperationsController::modules(), true)
            || $workspace === 'platform'
            || (($workspace === null || $workspace === '') && $this->hasPlatformAccess($request->user()));
    }

    /** @return list<string> */
    public function platformPermissionsForRoute(?Route $route): array
    {
        if ($route === null) {
            return [];
        }

        $name = (string) $route->getName();
        $method = $route->methods()[0] ?? 'GET';
        $uri = $route->uri();

        $namedPermissions = match (true) {
            $name === 'super-admin.roles-permissions' => ['roles.view'],
            str_starts_with($name, 'super-admin.schools.store') => ['platform.schools.create'],
            $name === 'super-admin.schools.directory.store' => ['platform.schools.create'],
            $name === 'super-admin.schools.import' => ['platform.schools.create'],
            $name === 'super-admin.schools.export' => ['platform.schools.view'],
            $name === 'super-admin.schools.update' => ['platform.schools.edit'],
            $name === 'super-admin.schools.destroy' => ['platform.schools.suspend'],
            $name === 'super-admin.schools.bulk' => ['platform.schools.edit'],
            $name === 'super-admin.schools.approve' => ['platform.schools.activate'],
            $name === 'super-admin.schools.reject' => ['platform.schools.suspend'],
            $name === 'super-admin.schools.documents.review' => ['platform.schools.edit'],
            str_starts_with($name, 'super-admin.plans.store') => ['platform.plans.create'],
            str_starts_with($name, 'super-admin.plans.update') => ['platform.plans.edit'],
            str_starts_with($name, 'super-admin.plans.destroy') => ['platform.plans.archive'],
            str_starts_with($name, 'super-admin.vendor-school-assignments.approve') => ['platform.vendors.approve'],
            str_starts_with($name, 'super-admin.vendor-school-assignments.reject') => ['platform.vendors.reject'],
            str_starts_with($name, 'super-admin.menu-permission'),
            str_starts_with($name, 'super-admin.endpoint'),
            str_starts_with($name, 'super-admin.roles.'),
            str_starts_with($name, 'super-admin.permissions.') => ['platform.roles.manage'],
            str_starts_with($name, 'super-admin.branches.') => ['platform.schools.edit'],
            str_starts_with($name, 'super-admin.users.') => ['platform.users.manage'],
            str_starts_with($name, 'super-admin.subscriptions.cancel') => ['platform.subscriptions.cancel'],
            str_starts_with($name, 'super-admin.subscriptions.plan.update') => ['platform.subscriptions.manage'],
            str_starts_with($name, 'super-admin.coupons.') => ['platform.coupons.manage'],
            str_starts_with($name, 'super-admin.categories.'),
            str_starts_with($name, 'super-admin.commissions.') => ['platform.marketplace.manage'],
            str_starts_with($name, 'approval-workflows.') => ['platform.approvals.manage'],
            str_starts_with($name, 'super-admin.tenants.') => ['platform.tenants.manage'],
            str_starts_with($name, 'super-admin.system-settings.cache.') => ['platform.system_settings.manage'],
            str_starts_with($name, 'tables.saved-filters.') => ['platform.schools.view'],
            default => [],
        };
        if ($namedPermissions !== []) {
            return $namedPermissions;
        }

        return $this->platformPermissionsForUri($method, $uri);
    }

    /** @return list<string> */
    private function platformPermissionsForUri(string $method, string $uri): array
    {
        return match (true) {
            $uri === 'api/v1/platform/dashboard' => ['platform.analytics.view'],
            $uri === 'api/v1/platform/tenants' && $method === 'GET' => ['platform.tenants.view'],
            $uri === 'api/v1/platform/tenants' => ['platform.tenants.manage'],
            str_starts_with($uri, 'api/v1/platform/tenants/') && $method === 'GET' && ! str_contains($uri, '/export') => ['platform.tenants.view'],
            str_ends_with($uri, '/export') && str_starts_with($uri, 'api/v1/platform/tenants/') => ['platform.tenants.view'],
            str_starts_with($uri, 'api/v1/platform/tenants/') => ['platform.tenants.manage'],
            $uri === 'api/v1/platform/schools' && $method === 'GET' => ['platform.schools.view'],
            str_contains($uri, '/platform/schools/{id}/approve') => ['platform.schools.activate'],
            str_contains($uri, '/platform/schools/{id}/reject') => ['platform.schools.suspend'],
            str_contains($uri, '/platform/schools/{id}/suspend') => ['platform.schools.suspend'],
            str_contains($uri, '/platform/schools/{id}/documents/{document}/review') => ['platform.schools.edit'],
            str_starts_with($uri, 'api/v1/platform/schools/') => ['platform.schools.edit'],
            $uri === 'api/v1/platform/subscriptions' && $method === 'GET' => ['platform.subscriptions.view'],
            str_contains($uri, '/platform/subscriptions/{id}/renew') => ['platform.subscriptions.renew'],
            str_starts_with($uri, 'api/v1/platform/subscriptions') => ['platform.subscriptions.manage'],
            str_starts_with($uri, 'api/v1/platform/invoices') || str_starts_with($uri, 'api/v1/platform/payments') || str_starts_with($uri, 'api/v1/platform/transactions') => ['platform.billing.view'],
            $uri === 'api/v1/platform/vendors' && $method === 'GET' => ['platform.vendors.view'],
            str_contains($uri, '/platform/vendors/{id}/verify') => ['platform.vendors.view'],
            str_starts_with($uri, 'api/v1/platform/vendors') => ['platform.vendors.view'],
            str_starts_with($uri, 'api/v1/platform/commission-rules') => ['platform.marketplace.manage'],
            str_starts_with($uri, 'api/v1/platform/support-tickets') && $method === 'GET' => ['platform.support_tickets.view'],
            str_starts_with($uri, 'api/v1/platform/support-tickets') => ['platform.support_tickets.respond'],
            str_starts_with($uri, 'api/v1/platform/audit-logs') => ['platform.audit_logs.view'],
            $uri === 'api/v1/platform/subscription-plans' && $method === 'GET' => ['platform.plans.view'],
            str_contains($uri, 'api/v1/platform/subscription-plans/{plan}') && $method === 'GET' => ['platform.plans.view'],
            str_starts_with($uri, 'api/v1/platform/subscription-plans') && $method === 'POST' => ['platform.plans.create'],
            str_starts_with($uri, 'api/v1/platform/subscription-plans') && $method === 'PATCH' => ['platform.plans.edit'],
            str_starts_with($uri, 'api/v1/platform/subscription-plans') => ['platform.plans.archive'],
            str_starts_with($uri, 'api/v1/platform/subscription-coupons') => ['platform.coupons.manage'],
            str_starts_with($uri, 'api/v1/platform/subscription-invoices') || str_starts_with($uri, 'api/v1/platform/subscription-payments') => ['platform.billing.manage'],
            str_starts_with($uri, 'api/v1/marketplace/platform') => ['platform.marketplace.manage'],
            default => [],
        };
    }
}

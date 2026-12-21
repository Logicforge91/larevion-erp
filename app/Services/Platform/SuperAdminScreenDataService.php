<?php

namespace App\Services\Platform;

use App\Models\ApprovalWorkflow;
use App\Models\AttendanceNotificationLog;
use App\Models\Branch;
use App\Models\CommissionRule;
use App\Models\FeatureFlag;
use App\Models\MarketplaceOrder;
use App\Models\MenuItem;
use App\Models\OrderReturn;
use App\Models\Permission;
use App\Models\PlatformTransaction;
use App\Models\ProductCategory;
use App\Models\RefundRequest;
use App\Models\Role;
use App\Models\RoleMenuItem;
use App\Models\RoutePermissionRequirement;
use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Models\Subscription;
use App\Models\SubscriptionCoupon;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorProduct;
use App\Models\VendorSettlement;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Services\ApprovalWorkflowService;
use App\Services\AuditActivityService;
use App\Services\PermissionService;
use App\Support\SchoolWorkspace;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Loads the module-specific listing data that SuperAdminController::show()
 * passes to its view. Extracted from the controller so each module's
 * data-loading logic is isolated and the controller stays thin.
 */
class SuperAdminScreenDataService
{
    public function __construct(
        private readonly SchoolWorkspace $workspace,
        private readonly TenantRepositoryInterface $tenants,
        private readonly PermissionService $permissionService,
        private readonly AuditActivityService $activities,
        private readonly ApprovalWorkflowService $approvalWorkflows,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function data(string $module, Request $request): array
    {
        $defaults = [
            'tenantRows' => collect(),
            'tenantFilters' => [],
            'subscriptionFilters' => [],
            'plans' => collect(),
            'activePlanOptions' => collect(),
            'moduleRows' => collect(),
            'schoolOptions' => collect(),
            'vendorOptions' => collect(),
            'schoolApprovals' => collect(),
            'tenantFeatures' => ['admissions', 'students', 'attendance', 'finance', 'marketplace'],
            'featureFlags' => collect(),
            'settingsMetrics' => [],
            'settingsOverview' => [],
            'workflowRows' => collect(),
            'workflowModules' => [],
            'workflowRoles' => collect(),
            'workflowUsers' => collect(),
        ];

        return match ($module) {
            'tenants' => array_merge($defaults, $this->tenantsData($request)),
            'school-approvals' => array_merge($defaults, $this->schoolApprovalsData()),
            'plans' => array_merge($defaults, $this->plansData()),
            'branches' => array_merge($defaults, $this->branchesData($request)),
            'subscriptions' => array_merge($defaults, $this->subscriptionsData($request)),
            'invoices' => array_merge($defaults, $this->invoicesData()),
            'transactions' => array_merge($defaults, $this->transactionsData()),
            'vendors' => array_merge($defaults, $this->vendorsData($request)),
            'commissions' => array_merge($defaults, $this->commissionsData($request)),
            'support-tickets' => array_merge($defaults, $this->supportTicketsData($request)),
            'audit-logs' => array_merge($defaults, $this->auditLogsData($request)),
            'approval-workflows' => array_merge($defaults, $this->approvalWorkflowsData()),
            'users' => array_merge($defaults, $this->usersData($request)),
            'coupons' => array_merge($defaults, $this->couponsData()),
            'categories' => array_merge($defaults, $this->categoriesData($request)),
            'settlements' => array_merge($defaults, $this->settlementsData()),
            'products' => array_merge($defaults, $this->productsData()),
            'orders' => array_merge($defaults, $this->ordersData()),
            'returns' => array_merge($defaults, $this->returnsData()),
            'refunds' => array_merge($defaults, $this->refundsData()),
            'roles', 'permissions', 'roles-permissions' => array_merge($defaults, $this->accessControlData($module, $request)),
            'notifications' => array_merge($defaults, $this->notificationsData()),
            'reports', 'system-settings' => array_merge($defaults, $this->settingsData()),
            'settings' => array_merge($defaults, $this->settingsData()),
            default => $defaults,
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function tenantsData(Request $request): array
    {
        $tenantFilters = $request->validate([
            'status' => ['nullable', Rule::in(['active', 'pending_activation', 'suspended', 'terminated'])],
            'plan' => ['nullable', 'string', 'max:60'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $tenantRows = $this->tenants->paginate(25, $tenantFilters['status'] ?? null, $tenantFilters['plan'] ?? null, $tenantFilters['search'] ?? null);
        $plans = SubscriptionPlan::query()->orderBy('name')->get(['code', 'name']);
        $tenantFeatures = FeatureFlag::query()->where('is_active', true)->orderBy('sort_order')->pluck('key')->all()
            ?: ['admissions', 'students', 'attendance', 'finance', 'marketplace'];

        return compact('tenantFilters', 'tenantRows', 'plans', 'tenantFeatures');
    }

    /**
     * @return array<string, mixed>
     */
    private function schoolApprovalsData(): array
    {
        $schoolApprovals = School::withoutGlobalScope(TenantScope::class)
            ->with([
                'contacts' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
                'documents' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
            ])
            ->withCount(['documents' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)])
            ->where('status', 'pending')
            ->latest()
            ->get();

        return compact('schoolApprovals');
    }

    /**
     * @return array<string, mixed>
     */
    private function plansData(): array
    {
        $featureFlags = FeatureFlag::query()->where('is_active', true)->orderBy('sort_order')->orderBy('label')->get(['key', 'label']);
        $moduleRows = SubscriptionPlan::query()->with(['features', 'limits'])->withCount('subscriptions')->latest()->get();

        return compact('featureFlags', 'moduleRows');
    }

    /**
     * @return array<string, mixed>
     */
    private function branchesData(Request $request): array
    {
        $school = $this->workspace->current();
        $moduleRows = Branch::withoutGlobalScope(TenantScope::class)->with(['school' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)])
            ->when($request->filled('school_id') && $school->exists, fn ($query) => $query->where('school_id', $school->getKey()))
            ->latest()->limit(100)->get();
        $schoolOptions = School::withoutGlobalScope(TenantScope::class)->orderBy('name')->get(['id', 'name']);

        return compact('moduleRows', 'schoolOptions');
    }

    /**
     * @return array<string, mixed>
     */
    private function subscriptionsData(Request $request): array
    {
        $activePlanOptions = SubscriptionPlan::query()->where('is_active', true)->orderBy('monthly_price')->orderBy('id')->get(['id', 'name']);
        $subscriptionFilters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['trialing', 'active', 'grace_period', 'past_due', 'canceled', 'pending_activation'])],
        ]);
        $search = $subscriptionFilters['search'] ?? null;
        $status = $subscriptionFilters['status'] ?? null;
        $moduleRows = Subscription::withoutGlobalScope(TenantScope::class)->with([
            'plan',
            'pendingPlan',
            'tenant',
            'school' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
        ])->when($status, fn ($query) => $query->where('status', $status))
            ->when(filled($search), function ($query) use ($search): void {
                $pattern = '%'.$search.'%';
                $query->where(function ($query) use ($pattern): void {
                    $query->whereHas('school', fn ($schoolQuery) => $schoolQuery->withoutGlobalScope(TenantScope::class)->whereLike('name', $pattern))
                        ->orWhereHas('tenant', fn ($tenantQuery) => $tenantQuery->whereLike('slug', $pattern))
                        ->orWhereHas('plan', fn ($planQuery) => $planQuery->whereLike('name', $pattern));
                });
            })
            ->latest('id')
            ->paginate(25)
            ->appends($subscriptionFilters);

        return compact('activePlanOptions', 'subscriptionFilters', 'moduleRows');
    }

    /**
     * @return array<string, mixed>
     */
    private function invoicesData(): array
    {
        $moduleRows = SubscriptionInvoice::query()->with([
            'subscription' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)->with(['plan', 'tenant', 'school' => fn ($schoolQuery) => $schoolQuery->withoutGlobalScope(TenantScope::class)]),
        ])->latest()->limit(100)->get();

        return compact('moduleRows');
    }

    /**
     * @return array<string, mixed>
     */
    private function transactionsData(): array
    {
        $moduleRows = PlatformTransaction::query()->with(['tenant', 'invoice'])->latest('occurred_at')->limit(100)->get();

        return compact('moduleRows');
    }

    /**
     * @return array<string, mixed>
     */
    private function vendorsData(Request $request): array
    {
        $search = trim((string) $request->query('search', ''));
        $moduleRows = Vendor::query()->withCount(['products', 'schoolAssignments'])
            ->when($search !== '', fn ($query) => $query->where(fn ($vendorQuery) => $vendorQuery
                ->whereLike('business_name', '%'.$search.'%')
                ->orWhereLike('email', '%'.$search.'%')
                ->orWhereLike('slug', '%'.$search.'%')))
            ->latest()->limit(100)->get();

        return compact('moduleRows');
    }

    /**
     * @return array<string, mixed>
     */
    private function commissionsData(Request $request): array
    {
        $moduleRows = CommissionRule::query()->with('vendor:id,business_name')->orderBy('priority')->latest()->limit(100)->get();
        $vendorOptions = Vendor::query()->orderBy('business_name')->get(['id', 'business_name']);

        return compact('moduleRows', 'vendorOptions');
    }

    /**
     * @return array<string, mixed>
     */
    private function supportTicketsData(Request $request): array
    {
        $search = trim((string) $request->query('search', ''));
        $moduleRows = SupportTicket::withoutGlobalScope(TenantScope::class)->with([
            'tenant:id,name',
            'school' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
            'requester:id,name,email',
        ])->when($search !== '', fn ($query) => $query->where(fn ($ticketQuery) => $ticketQuery
            ->whereLike('subject', '%'.$search.'%')
            ->orWhereLike('ticket_number', '%'.$search.'%')))
            ->latest()->limit(100)->get();

        return compact('moduleRows');
    }

    /**
     * @return array<string, mixed>
     */
    private function auditLogsData(Request $request): array
    {
        $auditFilters = $request->validate([
            'action' => ['nullable', 'string', 'max:100'],
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'tenant_id' => ['nullable', 'integer', Rule::exists('tenants', 'id')],
            'module' => ['nullable', Rule::in($this->activities->modules())],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
        $auditFilters['action'] = trim((string) ($auditFilters['action'] ?? '')) ?: null;
        $moduleRows = $this->activities->paginate($auditFilters, 50);
        $auditUsers = User::withoutGlobalScopes()->orderBy('name')->limit(250)->get(['id', 'name', 'email']);
        $auditTenants = Tenant::query()->orderBy('name')->limit(250)->get(['id', 'name']);
        $auditModules = $this->activities->modules();

        return compact('moduleRows', 'auditFilters', 'auditUsers', 'auditTenants', 'auditModules');
    }

    /**
     * @return array<string, mixed>
     */
    private function approvalWorkflowsData(): array
    {
        $workflowRows = ApprovalWorkflow::withoutGlobalScopes()
            ->with(['stages', 'tenant', 'school'])
            ->latest('id')
            ->get();
        $workflowModules = $this->approvalWorkflows->moduleLabels();
        $workflowRoles = Role::withoutGlobalScopes()->whereIn('slug', ['school_admin', 'school_owner', 'principal', 'accountant', 'hr', 'super_admin'])->orderBy('name')->get(['id', 'name', 'slug']);
        $workflowUsers = User::withoutGlobalScopes()->where('is_active', true)->orderBy('name')->limit(250)->get(['id', 'name', 'email']);

        return compact('workflowRows', 'workflowModules', 'workflowRoles', 'workflowUsers');
    }

    /**
     * @return array<string, mixed>
     */
    private function usersData(Request $request): array
    {
        $school = $this->workspace->current();
        $search = trim((string) $request->query('search', ''));
        $role = $request->query('role');
        $moduleRows = User::withoutGlobalScope(TenantScope::class)->with(['school' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)])
            ->when($request->filled('school_id') && $school->exists, fn ($query) => $query->where('school_id', $school->getKey()))
            ->when(in_array($role, ['school_owner'], true), fn ($query) => $query->where('role', $role))
            ->when($search !== '', fn ($query) => $query->where(fn ($userQuery) => $userQuery
                ->whereLike('name', '%'.$search.'%')
                ->orWhereLike('email', '%'.$search.'%')
                ->orWhereLike('role', '%'.$search.'%')))
            ->latest()->limit(100)->get();
        $schoolOptions = School::withoutGlobalScope(TenantScope::class)
            ->where('status', 'active')
            ->whereNotNull('tenant_id')
            ->whereHas('tenant', fn ($query) => $query->where('status', 'active'))
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        return compact('moduleRows', 'schoolOptions');
    }

    /**
     * @return array<string, mixed>
     */
    private function couponsData(): array
    {
        $moduleRows = SubscriptionCoupon::query()->latest()->limit(100)->get();

        return compact('moduleRows');
    }

    /**
     * @return array<string, mixed>
     */
    private function categoriesData(Request $request): array
    {
        $moduleRows = ProductCategory::query()->with('vendor')->withCount('products')->latest()->limit(100)->get();
        $vendorOptions = Vendor::query()->orderBy('business_name')->get(['id', 'business_name']);

        return compact('moduleRows', 'vendorOptions');
    }

    /**
     * @return array<string, mixed>
     */
    private function settlementsData(): array
    {
        $moduleRows = VendorSettlement::query()->with('vendor')->latest()->limit(100)->get();

        return compact('moduleRows');
    }

    /**
     * @return array<string, mixed>
     */
    private function productsData(): array
    {
        $moduleRows = VendorProduct::query()->with(['vendor', 'categoryRecord'])->latest()->limit(100)->get();

        return compact('moduleRows');
    }

    /**
     * @return array<string, mixed>
     */
    private function ordersData(): array
    {
        $moduleRows = MarketplaceOrder::withoutGlobalScope(TenantScope::class)->with(['school' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)])->latest()->limit(100)->get();

        return compact('moduleRows');
    }

    /**
     * @return array<string, mixed>
     */
    private function returnsData(): array
    {
        $moduleRows = OrderReturn::withoutGlobalScope(TenantScope::class)->with(['order', 'requester'])->latest()->limit(100)->get();

        return compact('moduleRows');
    }

    /**
     * @return array<string, mixed>
     */
    private function refundsData(): array
    {
        $moduleRows = RefundRequest::withoutGlobalScope(TenantScope::class)->with(['school' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)])->latest()->limit(100)->get();

        return compact('moduleRows');
    }

    /**
     * @return array<string, mixed>
     */
    private function accessControlData(string $module, Request $request): array
    {
        abort_unless($this->permissionService->hasPlatformAccess($request->user()), 403);
        $moduleRows = Role::withoutGlobalScope(TenantScope::class)
            ->with(['tenant', 'permissions'])
            ->orderBy('name')
            ->get();
        $permissionQuery = Permission::query()
            ->withCount(['roles' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)])
            ->orderBy('module')
            ->orderBy('name');
        $permissions = (clone $permissionQuery)->get();
        $permissionRows = $permissionQuery->paginate(15)->withQueryString();
        $accessTenants = Tenant::query()->orderBy('name')->get(['id', 'name']);
        $editRole = $moduleRows->find($request->integer('edit_role'));
        $editRole?->load('permissions');
        $canEditMenus = $editRole && $editRole->tenant_id === null;
        $menuOptions = $canEditMenus ? MenuItem::query()->orderBy('label')->get() : collect();
        $assignedMenus = $canEditMenus ? RoleMenuItem::query()->where('role_id', $editRole->id)->orderBy('position')->get()->groupBy('placement') : collect();
        $endpoints = RoutePermissionRequirement::query()->orderBy('endpoint')->pluck('endpoint')->unique()->values();
        $endpoint = $request->query('endpoint');
        $endpointPermissions = $endpoints->containsStrict($endpoint)
            ? RoutePermissionRequirement::query()->where('endpoint', $endpoint)->pluck('permission_id')
            : collect();
        $editPermission = $permissions->find($request->integer('edit_permission'));
        $accessSection = $module === 'roles-permissions' ? 'roles' : $module;

        return compact('moduleRows', 'permissions', 'permissionRows', 'accessTenants', 'editRole', 'editPermission', 'endpoints', 'endpoint', 'endpointPermissions', 'menuOptions', 'assignedMenus', 'accessSection');
    }

    /**
     * @return array<string, mixed>
     */
    private function notificationsData(): array
    {
        $moduleRows = AttendanceNotificationLog::withoutGlobalScope(TenantScope::class)->latest()->limit(100)->get();

        return compact('moduleRows');
    }

    /**
     * @return array<string, mixed>
     */
    private function settingsData(): array
    {
        $settingsMetrics = [
            ['label' => 'Active workspaces', 'value' => Tenant::query()->where('status', 'active')->count(), 'detail' => 'Tenant access currently enabled'],
            ['label' => 'Schools in directory', 'value' => School::withoutGlobalScope(TenantScope::class)->count(), 'detail' => 'Platform school records'],
            ['label' => 'Active users', 'value' => User::withoutGlobalScope(TenantScope::class)->where('is_active', true)->count(), 'detail' => 'Accounts allowed to sign in'],
        ];
        $settingsOverview = [
            ['label' => 'Application', 'value' => (string) config('app.name', 'EduNexa'), 'detail' => 'Configured application name'],
            ['label' => 'Environment', 'value' => ucfirst((string) config('app.env', 'production')), 'detail' => config('app.debug') ? 'Debug mode is enabled' : 'Debug mode is disabled'],
            ['label' => 'Database', 'value' => strtoupper((string) config('database.default', 'mysql')), 'detail' => 'Primary application connection'],
            ['label' => 'Queue', 'value' => strtoupper((string) config('queue.default', 'sync')), 'detail' => 'Background job connection'],
            ['label' => 'Cache', 'value' => strtoupper((string) config('cache.default', 'file')), 'detail' => 'Application cache store'],
            ['label' => 'Session', 'value' => strtoupper((string) config('session.driver', 'file')), 'detail' => 'Authenticated session store'],
        ];

        return compact('settingsMetrics', 'settingsOverview');
    }
}

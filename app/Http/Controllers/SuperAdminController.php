<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\CommissionRule;
use App\Models\FeatureFlag;
use App\Models\PlatformTransaction;
use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorSchoolAssignment;
use App\Repositories\TenantRepository;
use App\Services\PlatformAuditService;
use App\Services\SchoolApprovalService;
use App\Services\SchoolOnboardingService;
use App\Services\SubscriptionService;
use App\Support\Money;
use App\Support\SchoolWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SuperAdminController extends Controller
{
    public function __construct(private readonly SchoolWorkspace $workspace) {}

    public function storeSchool(Request $request, SchoolOnboardingService $onboarding, PlatformAuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'address' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:40'],
            'owner_name' => ['required', 'string', 'max:150'],
            'owner_email' => ['required', 'email', 'max:255'],
            'owner_phone' => ['nullable', 'string', 'max:40'],
            'documents' => ['required', 'array', 'min:1', 'max:10'],
            'documents.*' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);
        $data['documents'] = collect($request->file('documents', []))->map(fn ($file): array => ['type' => 'registration', 'file' => $file])->all();
        $school = $onboarding->register($data);
        $audit->record($request, 'platform.school.registered', $school);

        return redirect()->route('super-admin.module', ['module' => 'school-approvals'])->with('status', "School {$school->name} submitted for approval.");
    }

    public function approveSchool(Request $request, int $id, SchoolApprovalService $approvals, PlatformAuditService $audit): RedirectResponse
    {
        $data = $request->validate(['notes' => ['nullable', 'string', 'max:2000']]);
        $school = $approvals->approve($id, $request->user(), $data['notes'] ?? null);
        $audit->record($request, 'platform.school.approved', $school);

        return back()->with('status', "School {$school->name} approved and owner invitation sent.");
    }

    public function rejectSchool(Request $request, int $id, SchoolApprovalService $approvals, PlatformAuditService $audit): RedirectResponse
    {
        $data = $request->validate(['notes' => ['required', 'string', 'max:2000']]);
        $school = $approvals->reject($id, $request->user(), $data['notes']);
        $audit->record($request, 'platform.school.rejected', $school);

        return back()->with('status', "School {$school->name} rejected.");
    }

    public function reviewSchoolDocument(Request $request, int $id, int $document, SchoolApprovalService $approvals, PlatformAuditService $audit): RedirectResponse
    {
        $school = School::withoutGlobalScope(TenantScope::class)->findOrFail($id);
        $schoolDocument = $school->documents()->withoutGlobalScope(TenantScope::class)->findOrFail($document);
        $verified = $request->boolean('verified');
        $approvals->reviewDocument($school, $schoolDocument, $request->user(), $verified, $request->input('note'));
        $audit->record($request, $verified ? 'platform.school_document.verified' : 'platform.school_document.rejected', $schoolDocument);

        return back()->with('status', $verified ? 'School document verified.' : 'School document rejected.');
    }

    public function storePlan(Request $request, SubscriptionService $subscriptions, PlatformAuditService $audit): RedirectResponse
    {
        $plan = $subscriptions->createPlan($this->validatedPlan($request));
        $audit->record($request, 'platform.subscription_plan.created', $plan);

        return back()->with('status', "Plan {$plan->name} created.");
    }

    public function updatePlan(Request $request, SubscriptionPlan $plan, SubscriptionService $subscriptions, PlatformAuditService $audit): RedirectResponse
    {
        $plan = $subscriptions->updatePlan($plan, $this->validatedPlan($request, $plan));
        $audit->record($request, 'platform.subscription_plan.updated', $plan);

        return back()->with('status', "Plan {$plan->name} updated.");
    }

    public function destroyPlan(Request $request, SubscriptionPlan $plan, PlatformAuditService $audit): RedirectResponse
    {
        abort_if($plan->subscriptions()->exists(), 409, 'Plans with subscriptions cannot be deleted. Deactivate the plan instead.');
        $plan->delete();
        $audit->record($request, 'platform.subscription_plan.deleted', $plan);

        return back()->with('status', 'Subscription plan deleted.');
    }

    public function show(Request $request, string $module, TenantRepository $tenants): View
    {
        $school = $this->workspace->current();
        $pages = [
            'create-school' => ['eyebrow' => 'School Management', 'title' => 'Create school', 'description' => 'Register a new school, configure its first branch and invite the initial administrator.', 'action' => null],
            'school-details' => ['eyebrow' => 'School Management', 'title' => $school->name ?: 'School details', 'description' => 'Review the school profile, branches, users, subscription and recent activity.', 'action' => 'Edit school'],
            'branches' => ['eyebrow' => 'School Management', 'title' => 'Branches', 'description' => 'Review school branches, contacts, status and tenant assignments.', 'action' => 'Add branch'],
            'school-approvals' => ['eyebrow' => 'School Management', 'title' => 'School approvals', 'description' => 'Review registration requests and validate submitted documents before approval.', 'action' => null],
            'tenants' => ['eyebrow' => 'Platform Management', 'title' => 'Tenant workspaces', 'description' => 'Provision, configure and monitor isolated school workspaces.', 'action' => 'Create workspace'],
            'plans' => ['eyebrow' => 'Subscription', 'title' => 'Subscription plans', 'description' => 'Configure pricing, features and usage limits available to schools.', 'action' => 'Create plan'],
            'subscriptions' => ['eyebrow' => 'Subscription', 'title' => 'Subscriptions', 'description' => 'Track school plans, renewal dates and payment health across the platform.', 'action' => 'Export subscriptions'],
            'invoices' => ['eyebrow' => 'Subscription', 'title' => 'Invoices', 'description' => 'Review subscription invoices, due dates, payment status and downloadable documents.', 'action' => 'Export invoices'],
            'transactions' => ['eyebrow' => 'Subscription', 'title' => 'Transactions', 'description' => 'Review payment activity, gateways, amounts and settlement status.', 'action' => 'Export transactions'],
            'coupons' => ['eyebrow' => 'Subscription', 'title' => 'Coupons', 'description' => 'Manage promotional codes, eligibility, validity periods and redemption status.', 'action' => 'Create coupon'],
            'vendors' => ['eyebrow' => 'Vendor Management', 'title' => 'All vendors', 'description' => 'Manage vendor profiles, product catalogues, sales performance and status.', 'action' => 'Add vendor'],
            'vendor-approvals' => ['eyebrow' => 'Vendor Management', 'title' => 'Vendor approvals', 'description' => 'Review vendor onboarding, documents, compliance and approval decisions.', 'action' => null],
            'categories' => ['eyebrow' => 'Vendor Management', 'title' => 'Categories', 'description' => 'Organize marketplace products and manage category visibility.', 'action' => 'Add category'],
            'commissions' => ['eyebrow' => 'Vendor Management', 'title' => 'Commission management', 'description' => 'Create rules and filter commission rates by category and vendor.', 'action' => 'Add commission rule'],
            'settlements' => ['eyebrow' => 'Vendor Management', 'title' => 'Settlements', 'description' => 'Approve vendor payouts with a clear view of gross amount, deductions and net amount.', 'action' => 'Export settlements'],
            'products' => ['eyebrow' => 'Marketplace', 'title' => 'Products', 'description' => 'Review approved marketplace products, categories, vendors and publishing status.', 'action' => 'Export products'],
            'orders' => ['eyebrow' => 'Marketplace', 'title' => 'Orders', 'description' => 'Monitor marketplace orders, fulfilment, cancellations and delivery status.', 'action' => 'Export orders'],
            'returns' => ['eyebrow' => 'Marketplace', 'title' => 'Returns', 'description' => 'Review return requests, exchanges and supporting evidence.', 'action' => null],
            'refunds' => ['eyebrow' => 'Marketplace', 'title' => 'Refunds', 'description' => 'Review refund requests, payment references and approval status.', 'action' => null],
            'users' => ['eyebrow' => 'Administration', 'title' => 'Users', 'description' => 'Manage platform users, workspace access, activation and suspension.', 'action' => 'Invite user'],
            'roles-permissions' => ['eyebrow' => 'Administration', 'title' => 'Roles & permissions', 'description' => 'Configure role, tenant, branch and record-level access policies.', 'action' => 'Create role'],
            'support-tickets' => ['eyebrow' => 'Administration', 'title' => 'Support tickets', 'description' => 'Resolve school and vendor requests with a focused conversation workspace.', 'action' => 'New ticket'],
            'audit-logs' => ['eyebrow' => 'Administration', 'title' => 'Audit logs', 'description' => 'Trace platform changes by user, tenant, action and timestamp.', 'action' => 'Export audit log'],
            'notifications' => ['eyebrow' => 'Administration', 'title' => 'Notifications', 'description' => 'Manage platform announcements, delivery status and notification templates.', 'action' => 'Create notification'],
            'settings' => ['eyebrow' => 'Administration', 'title' => 'Global settings', 'description' => 'Control platform branding, integrations, communications and security policies.', 'action' => 'Save changes'],
        ];

        abort_unless(isset($pages[$module]), 404);

        $vendorAssignments = $module === 'vendor-approvals'
            ? VendorSchoolAssignment::withoutGlobalScope(TenantScope::class)->with([
                'vendor:id,business_name,email',
                'school' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)->select(['id', 'name']),
            ])->where('status', 'pending')->latest()->get()
            : collect();
        $tenantRows = collect();
        $tenantFilters = [];
        $plans = collect();
        $moduleRows = collect();
        $schoolApprovals = collect();
        $tenantFeatures = ['admissions', 'students', 'attendance', 'finance', 'marketplace'];
        $featureFlags = collect();
        if ($module === 'tenants') {
            $tenantFilters = $request->validate([
                'status' => ['nullable', Rule::in(['active', 'pending_activation', 'suspended', 'terminated'])],
                'plan' => ['nullable', 'string', 'max:60'],
                'search' => ['nullable', 'string', 'max:100'],
            ]);
            $tenantRows = $tenants->paginate(25, $tenantFilters['status'] ?? null, $tenantFilters['plan'] ?? null, $tenantFilters['search'] ?? null);
            $plans = SubscriptionPlan::query()->orderBy('name')->get(['code', 'name']);
            $tenantFeatures = FeatureFlag::query()->where('is_active', true)->orderBy('sort_order')->pluck('key')->all() ?: $tenantFeatures;
        }

        if ($module === 'school-approvals') {
            $schoolApprovals = School::withoutGlobalScope(TenantScope::class)
                ->with([
                    'contacts' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
                    'documents' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
                ])
                ->withCount(['documents' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)])
                ->where('status', 'pending')
                ->latest()
                ->get();
        } elseif ($module === 'plans') {
            $featureFlags = FeatureFlag::query()->where('is_active', true)->orderBy('sort_order')->orderBy('label')->get(['key', 'label']);
            $moduleRows = SubscriptionPlan::query()->with(['features', 'limits'])->withCount('subscriptions')->latest()->get();
        } elseif ($module === 'branches') {
            $moduleRows = Branch::withoutGlobalScope(TenantScope::class)->with(['school' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)])->latest()->limit(100)->get();
        } elseif ($module === 'subscriptions') {
            $moduleRows = Subscription::withoutGlobalScope(TenantScope::class)->with([
                'plan',
                'tenant',
                'school' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
            ])->latest()->limit(100)->get();
        } elseif ($module === 'invoices') {
            $moduleRows = SubscriptionInvoice::query()->with([
                'subscription' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)->with(['plan', 'tenant', 'school' => fn ($schoolQuery) => $schoolQuery->withoutGlobalScope(TenantScope::class)]),
            ])->latest()->limit(100)->get();
        } elseif ($module === 'transactions') {
            $moduleRows = PlatformTransaction::query()->with(['tenant', 'invoice'])->latest('occurred_at')->limit(100)->get();
        } elseif ($module === 'vendors') {
            $moduleRows = Vendor::query()->withCount(['products', 'schoolAssignments'])->latest()->limit(100)->get();
        } elseif ($module === 'commissions') {
            $moduleRows = CommissionRule::query()->with('vendor:id,business_name')->orderBy('priority')->latest()->limit(100)->get();
        } elseif ($module === 'support-tickets') {
            $moduleRows = SupportTicket::query()->with([
                'tenant:id,name',
                'school' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
                'requester:id,name,email',
            ])->latest()->limit(100)->get();
        } elseif ($module === 'audit-logs') {
            $moduleRows = AuditLog::withoutGlobalScopes()->with([
                'school' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
                'user' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
            ])->latest()->limit(100)->get();
        } elseif ($module === 'users') {
            $moduleRows = User::withoutGlobalScope(TenantScope::class)->with(['school' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)])->latest()->limit(100)->get();
        }

        return view('super-admin.module', [
            'module' => $module,
            'page' => $pages[$module],
            'school' => $school,
            'vendorAssignments' => $vendorAssignments,
            'tenantRows' => $tenantRows,
            'tenantFilters' => $tenantFilters,
            'plans' => $plans,
            'moduleRows' => $moduleRows,
            'schoolApprovals' => $schoolApprovals,
            'tenantFeatures' => $tenantFeatures,
            'featureFlags' => $featureFlags,
            'listingColumns' => $this->listingColumns($module),
        ]);
    }

    /** @return array<string, mixed> */
    private function validatedPlan(Request $request, ?SubscriptionPlan $plan = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:60', 'alpha_dash', Rule::unique('subscription_plans', 'code')->ignore($plan?->id)],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'monthly_price' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'annual_price' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'currency' => ['required', 'string', 'size:3'],
            'trial_days' => ['required', 'integer', 'min:0', 'max:365'],
            'is_active' => ['sometimes', 'boolean'],
            'features' => ['sometimes', 'array'],
            'features.*' => ['string', 'max:100'],
            'limits' => ['sometimes', 'array'],
            'limits.*' => ['nullable', 'integer', 'min:0'],
        ]);
        $featureKeys = FeatureFlag::query()->where('is_active', true)->pluck('key')->all();
        $selectedFeatures = collect($data['features'] ?? [])->filter()->values()->all();
        validator(['features' => $selectedFeatures], ['features.*' => [Rule::in($featureKeys)]])->validate();
        $limits = collect($data['limits'] ?? [])->filter(fn ($quantity): bool => $quantity !== null && $quantity !== '')->map(fn ($quantity, $metric): array => [
            'metric' => $metric,
            'quantity' => (int) $quantity,
        ])->values()->all();

        return [
            ...$data,
            'monthly_price' => Money::toMinor($data['monthly_price']),
            'annual_price' => Money::toMinor($data['annual_price']),
            'currency' => strtoupper($data['currency']),
            'features' => collect($selectedFeatures)->map(fn (string $feature): array => ['feature' => $feature, 'enabled' => true])->all(),
            'limits' => $limits,
        ];
    }

    /** @return array<int, string> */
    private function listingColumns(string $module): array
    {
        return match ($module) {
            'branches' => ['Branch', 'School', 'Contact', 'Status'],
            'plans' => ['Plan', 'Price', 'Schools', 'Status'],
            'subscriptions' => ['School', 'Plan', 'Renewal', 'Payment status'],
            'invoices' => ['Invoice', 'School', 'Amount', 'Status'],
            'transactions' => ['Transaction ID', 'Amount', 'Gateway', 'Status'],
            'vendors' => ['Vendor', 'Products', 'Sales', 'Status'],
            'categories' => ['Category', 'Products', 'Commission', 'Status'],
            'commissions' => ['Rule', 'Category', 'Vendor', 'Rate'],
            'settlements' => ['Vendor', 'Gross amount', 'Deductions', 'Net amount'],
            'products' => ['Product', 'Vendor', 'Category', 'Status'],
            'orders' => ['Order', 'School', 'Vendor', 'Status'],
            'returns', 'refunds' => ['Request', 'Order', 'Amount', 'Status'],
            'users' => ['User', 'Role', 'Tenant', 'Status'],
            'roles-permissions' => ['Role', 'Modules', 'Scope', 'Status'],
            'support-tickets' => ['Ticket', 'Requester', 'Priority', 'Status'],
            'audit-logs' => ['User', 'Action', 'Tenant', 'Timestamp'],
            'notifications' => ['Notification', 'Audience', 'Channel', 'Status'],
            default => ['Record', 'Details', 'Owner', 'Status'],
        };
    }
}

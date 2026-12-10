<?php

namespace App\Http\Controllers;

use App\Models\Scopes\TenantScope;
use App\Models\SubscriptionPlan;
use App\Models\VendorSchoolAssignment;
use App\Repositories\TenantRepository;
use App\Support\SchoolWorkspace;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SuperAdminController extends Controller
{
    public function __construct(private readonly SchoolWorkspace $workspace) {}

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
            ? VendorSchoolAssignment::query()->with([
                'vendor:id,business_name,email',
                'school' => fn ($query) => $query->withoutGlobalScope(TenantScope::class)->select(['id', 'name']),
            ])->where('status', 'pending')->latest()->get()
            : collect();
        $tenantRows = collect();
        $tenantFilters = [];
        $plans = collect();
        $tenantFeatures = ['admissions', 'students', 'attendance', 'finance', 'marketplace'];
        if ($module === 'tenants') {
            $tenantFilters = $request->validate([
                'status' => ['nullable', Rule::in(['active', 'pending_activation', 'suspended', 'terminated'])],
                'plan' => ['nullable', 'string', 'max:60'],
                'search' => ['nullable', 'string', 'max:100'],
            ]);
            $tenantRows = $tenants->paginate(25, $tenantFilters['status'] ?? null, $tenantFilters['plan'] ?? null, $tenantFilters['search'] ?? null);
            $plans = SubscriptionPlan::query()->orderBy('name')->get(['code', 'name']);
        }

        return view('super-admin.module', [
            'module' => $module,
            'page' => $pages[$module],
            'school' => $school,
            'vendorAssignments' => $vendorAssignments,
            'tenantRows' => $tenantRows,
            'tenantFilters' => $tenantFilters,
            'plans' => $plans,
            'tenantFeatures' => $tenantFeatures,
            'listingColumns' => $this->listingColumns($module),
        ]);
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

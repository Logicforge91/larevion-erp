<?php

namespace App\Http\Controllers;

use App\Support\SchoolWorkspace;
use Illuminate\View\View;

class SuperAdminController extends Controller
{
    public function __construct(private readonly SchoolWorkspace $workspace)
    {
    }

    public function show(string $module): View
    {
        $school = $this->workspace->current();
        $pages = [
            'create-school' => ['eyebrow' => 'School Management', 'title' => 'Create school', 'description' => 'Register a new school, configure its first branch and invite the initial administrator.', 'action' => null],
            'school-details' => ['eyebrow' => 'School Management', 'title' => $school->name ?: 'School details', 'description' => 'Review the school profile, branches, users, subscription and recent activity.', 'action' => 'Edit school'],
            'school-approvals' => ['eyebrow' => 'School Management', 'title' => 'School approvals', 'description' => 'Review registration requests and validate submitted documents before approval.', 'action' => null],
            'plans' => ['eyebrow' => 'Subscription', 'title' => 'Subscription plans', 'description' => 'Configure pricing, features and usage limits available to schools.', 'action' => 'Create plan'],
            'subscriptions' => ['eyebrow' => 'Subscription', 'title' => 'Subscriptions', 'description' => 'Track school plans, renewal dates and payment health across the platform.', 'action' => 'Export subscriptions'],
            'transactions' => ['eyebrow' => 'Subscription', 'title' => 'Transactions', 'description' => 'Review payment activity, gateways, amounts and settlement status.', 'action' => 'Export transactions'],
            'vendors' => ['eyebrow' => 'Vendor Management', 'title' => 'All vendors', 'description' => 'Manage vendor profiles, product catalogues, sales performance and status.', 'action' => 'Add vendor'],
            'commissions' => ['eyebrow' => 'Vendor Management', 'title' => 'Commission management', 'description' => 'Create rules and filter commission rates by category and vendor.', 'action' => 'Add commission rule'],
            'settlements' => ['eyebrow' => 'Vendor Management', 'title' => 'Settlements', 'description' => 'Approve vendor payouts with a clear view of gross amount, deductions and net amount.', 'action' => 'Export settlements'],
            'support-tickets' => ['eyebrow' => 'Administration', 'title' => 'Support tickets', 'description' => 'Resolve school and vendor requests with a focused conversation workspace.', 'action' => 'New ticket'],
            'audit-logs' => ['eyebrow' => 'Administration', 'title' => 'Audit logs', 'description' => 'Trace platform changes by user, tenant, action and timestamp.', 'action' => 'Export audit log'],
            'settings' => ['eyebrow' => 'Administration', 'title' => 'Global settings', 'description' => 'Control platform branding, integrations, communications and security policies.', 'action' => 'Save changes'],
        ];

        abort_unless(isset($pages[$module]), 404);

        return view('super-admin.module', [
            'module' => $module,
            'page' => $pages[$module],
            'school' => $school,
        ]);
    }
}

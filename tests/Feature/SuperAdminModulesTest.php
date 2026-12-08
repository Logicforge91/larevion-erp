<?php

namespace Tests\Feature;

use Tests\TestCase;

class SuperAdminModulesTest extends TestCase
{
    public function test_super_admin_module_pages_render_their_required_surfaces(): void
    {
        $pages = [
            'create-school' => ['School registration', 'data-stepper'],
            'school-details' => ['Northbridge Academy', 'data-detail-tab'],
            'school-approvals' => ['School approvals', 'data-approve-request'],
            'plans' => ['Subscription plans', 'data-edit-plan'],
            'subscriptions' => ['Subscriptions', 'Payment status'],
            'transactions' => ['Transactions', 'Transaction ID'],
            'vendors' => ['All vendors', 'Products'],
            'commissions' => ['Commission rule form', 'Category'],
            'settlements' => ['Settlements', 'Gross amount'],
            'support-tickets' => ['Support tickets', 'conversation-panel'],
            'audit-logs' => ['Audit logs', 'Change details'],
            'settings' => ['Global settings', 'Branding'],
        ];

        foreach ($pages as $module => [$title, $control]) {
            $response = $this->get('/super-admin/'.$module);

            $response->assertSuccessful();
            $response->assertSee($title, false);
            $response->assertSee($control, false);
        }
    }
}

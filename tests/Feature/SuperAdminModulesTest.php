<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminModulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_super_admin_module_pages_render_their_required_surfaces(): void
    {
        $this->signInAs('super_admin');

        $pages = [
            'create-school' => ['School registration', 'module-form'],
            'school-details' => ['Northbridge Academy', 'Detailed school records are ready for live modules'],
            'school-approvals' => ['School approvals', 'No records available'],
            'plans' => ['Subscription plans', 'No records available'],
            'subscriptions' => ['Subscriptions', 'Payment status'],
            'transactions' => ['Transactions', 'Transaction ID'],
            'vendors' => ['All vendors', 'Products'],
            'commissions' => ['Commission management', 'Category'],
            'settlements' => ['Settlements', 'Gross amount'],
            'support-tickets' => ['Support tickets', 'Support tickets records'],
            'audit-logs' => ['Audit logs', 'Audit logs records'],
            'settings' => ['Global settings', 'Global settings records'],
        ];

        foreach ($pages as $module => [$title, $control]) {
            $response = $this->get('/super-admin/'.$module);

            $response->assertSuccessful();
            $response->assertSee($title, false);
            $response->assertSee($control, false);
        }
    }
}

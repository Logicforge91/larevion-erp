<?php

namespace Tests\Feature;

use Tests\TestCase;

class ReportsSettingsUiTest extends TestCase
{
    public function test_report_center_exposes_categories_filters_visualization_and_exports(): void
    {
        $this->get('/school-admin/modules/reports')
            ->assertSuccessful()
            ->assertSee('Report Center', false)
            ->assertSee('Student Reports', false)
            ->assertSee('Attendance Reports', false)
            ->assertSee('Academic Reports', false)
            ->assertSee('Financial Reports', false)
            ->assertSeeText('HR & Payroll')
            ->assertSee('Transport Reports', false)
            ->assertSee('Inventory Reports', false)
            ->assertSee('Vendor Reports', false)
            ->assertSee('Date from', false)
            ->assertSee('Academic year', false)
            ->assertSee('Report visualization', false)
            ->assertSee('CSV', false)
            ->assertSee('Excel', false)
            ->assertSee('Download PDF', false);
    }

    public function test_report_category_screens_are_directly_routable(): void
    {
        foreach (['student-reports', 'attendance-reports', 'academic-reports', 'financial-reports', 'hr-payroll', 'transport-reports', 'inventory-reports', 'vendor-reports'] as $screen) {
            $this->get('/school-admin/modules/reports/'.$screen)->assertSuccessful()->assertSee('Report filters', false);
        }
    }

    public function test_settings_exposes_configuration_sections_and_teacher_matrix(): void
    {
        $this->get('/school-admin/modules/settings')
            ->assertSuccessful()
            ->assertSee('Configuration center', false)
            ->assertSee('School profile', false)
            ->assertSee('Branch management', false)
            ->assertSee('Academic settings', false)
            ->assertSee('Payment settings', false)
            ->assertSee('Notification settings', false)
            ->assertSee('Document templates', false)
            ->assertSee('Subscription', false)
            ->assertSee('Data management', false)
            ->assertSee('Audit logs', false)
            ->assertSee('Teacher role', false)
            ->assertSee('Students', false)
            ->assertSee('Approve', false)
            ->assertSee('Backend enforcement required', false);
    }

    public function test_settings_sections_are_directly_routable(): void
    {
        foreach (['profile', 'branding', 'branches', 'academic', 'general', 'roles-permissions', 'users', 'payment', 'notifications', 'documents', 'custom-fields', 'subscription', 'security', 'data-management', 'audit-logs'] as $screen) {
            $this->get('/school-admin/modules/settings/'.$screen)->assertSuccessful()->assertSee('School controls', false);
        }
    }
}

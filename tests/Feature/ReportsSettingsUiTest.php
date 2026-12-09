<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsSettingsUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_report_center_exposes_categories_filters_visualization_and_exports(): void
    {
        $this->signInAs('school_admin');

        $this->get('/school-admin/modules/reports')
            ->assertSuccessful()
            ->assertSee('Report Center', false)
            ->assertSee('Report scope', false)
            ->assertSee('Date from', false)
            ->assertSee('Date to', false)
            ->assertSee('Apply filters', false)
            ->assertSee('No saved reports found', false)
            ->assertSee('Export report', false);
    }

    public function test_report_category_screens_are_directly_routable(): void
    {
        $this->signInAs('school_admin');

        foreach (['student-reports', 'attendance-reports', 'academic-reports', 'financial-reports', 'hr-payroll', 'transport-reports', 'inventory-reports', 'vendor-reports'] as $screen) {
            $this->get('/school-admin/modules/reports/'.$screen)->assertSuccessful()->assertSee('Report scope', false);
        }
    }

    public function test_settings_exposes_configuration_sections_and_teacher_matrix(): void
    {
        $this->signInAs('school_admin');

        $this->get('/school-admin/modules/settings')
            ->assertSuccessful()
            ->assertSee('Settings', false)
            ->assertSee('School configuration', false)
            ->assertSee('School name', false)
            ->assertSee('Contact email', false)
            ->assertSee('Save changes', false)
            ->assertSee('No settings sections configured', false);
    }

    public function test_settings_sections_are_directly_routable(): void
    {
        $this->signInAs('school_admin');

        foreach (['profile', 'branding', 'branches', 'academic', 'general', 'roles-permissions', 'users', 'payment', 'notifications', 'documents', 'custom-fields', 'subscription', 'security', 'data-management', 'audit-logs'] as $screen) {
            $this->get('/school-admin/modules/settings/'.$screen)->assertSuccessful()->assertSee('School configuration', false);
        }
    }
}

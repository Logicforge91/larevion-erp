<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\DashboardConfigurationService;
use PHPUnit\Framework\TestCase;

class DashboardConfigurationServiceTest extends TestCase
{
    public function test_catalog_defaults_are_normalized_and_unknown_components_are_removed(): void
    {
        $service = new DashboardConfigurationService;

        $configuration = $service->normalize([
            'layout' => 'compact',
            'kpis' => ['metric-schools', 'metric-unknown'],
            'charts' => ['primary-chart', 'chart-unknown'],
            'widgets' => ['activity', 'widget-unknown'],
            'filters' => ['date_from' => '2026-01-01', 'school_id' => '8'],
        ], 'platform');

        $this->assertSame('compact', $configuration['layout']);
        $this->assertSame(['metric-schools'], $configuration['kpis']);
        $this->assertSame(['primary-chart'], $configuration['charts']);
        $this->assertSame(['activity'], $configuration['widgets']);
        $this->assertSame(8, $configuration['filters']['school_id']);
    }

    public function test_missing_component_groups_use_workspace_defaults(): void
    {
        $service = new DashboardConfigurationService;
        $user = (new User)->forceFill(['preferences' => ['dashboards' => ['platform' => ['layout' => 'focus']]]]);

        $configuration = $service->configuration($user, 'platform');

        $this->assertSame('focus', $configuration['layout']);
        $this->assertCount(6, $configuration['kpis']);
        $this->assertSame(['primary-chart'], $configuration['charts']);
        $this->assertContains('activity', $configuration['widgets']);
    }

    public function test_only_administrative_roles_can_customize_dashboards(): void
    {
        $service = new DashboardConfigurationService;

        $this->assertTrue($service->canCustomize(new User(['role' => 'super_admin'])));
        $this->assertTrue($service->canCustomize(new User(['role' => 'school_admin'])));
        $this->assertFalse($service->canCustomize(new User(['role' => 'teacher'])));
    }
}

<?php

namespace Tests\Feature;

use Tests\TestCase;

class PortalRegistryTest extends TestCase
{
    public function test_public_home_links_each_role_to_its_dedicated_auth_entry_points(): void
    {
        $response = $this->withoutMiddleware()->get(route('home'))->assertOk();

        foreach (collect(config('portals.modules'))->filter(fn (array $module): bool => $module['public'] ?? true) as $module) {
            $response->assertSee('href="'.route($module['login_route'], [], false).'"', false);
        }

        foreach (['student', 'parent', 'vendor'] as $moduleKey) {
            $module = config('portals.modules.'.$moduleKey);

            $response->assertSee('href="'.route($module['register_route'], [], false).'"', false);
        }
    }

    public function test_each_workspace_login_entry_point_preserves_its_module_context(): void
    {
        foreach (config('portals.modules') as $moduleKey => $module) {
            $response = $this->get(route($module['login_route']))
                ->assertOk()
                ->assertViewIs('auth.index');

            $response->assertSee('name="module" value="'.$moduleKey.'"', false)
                ->assertSee('action="'.route($module['login_route'].'.store', [], false).'"', false);
        }
    }

    public function test_platform_dashboard_links_to_each_registered_portal_home(): void
    {
        $response = $this->withoutMiddleware()->get(route('dashboard'))->assertOk();

        foreach (config('portals.modules') as $module) {
            $response->assertSee('href="'.route($module['home_route']).'"', false);
        }
    }

    public function test_operational_roles_render_separate_role_specific_homepages(): void
    {
        foreach ([
            'principal' => ['route' => 'principal.portal', 'heading' => 'Priority areas'],
            'accountant' => ['route' => 'accountant.portal', 'heading' => 'Daily work queue'],
            'hr' => ['route' => 'hr.portal', 'heading' => 'Daily work queue'],
        ] as $role => $page) {
            $this->withoutMiddleware()
                ->get(route($page['route']))
                ->assertOk()
                ->assertSee(($role === 'hr' ? 'HR' : ucfirst($role)).' Portal', false)
                ->assertSee($page['heading'], false)
                ->assertSee('portal-role-dashboard', false);
        }
    }
}

<?php

namespace Tests\Feature;

use Tests\TestCase;

class PortalRegistryTest extends TestCase
{
    public function test_public_home_links_each_role_to_its_dedicated_auth_entry_points(): void
    {
        $response = $this->withoutMiddleware()->get(route('home'))->assertOk();

        foreach (config('portals.modules') as $module) {
            $response
                ->assertSee('href="'.route($module['login_route']).'"', false)
                ->assertSee('data-module-register="'.route($module['register_route']).'"', false);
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

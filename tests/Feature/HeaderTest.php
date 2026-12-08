<?php

namespace Tests\Feature;

use Tests\TestCase;

class HeaderTest extends TestCase
{
    public function test_the_global_header_exposes_workspace_context_and_user_actions(): void
    {
        $response = $this->get('/');

        $response->assertSuccessful();
        $response->assertSee('headerSchoolLogo', false);
        $response->assertSee('School');
        $response->assertSee('Branch');
        $response->assertSee('Academic year');
        $response->assertSee('globalSearch', false);
        $response->assertSee('Quick create');
        $response->assertSee('Select language');
        $response->assertSee('data-logout', false);
    }
}

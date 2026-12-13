<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomeControllerTest extends TestCase
{
    public function test_home_page_renders_portal_cards_with_tone_classes(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('larevion-home-role-card--teal');
        $response->assertSee('larevion-home-role-card--blue');
        $response->assertSee('larevion-home-team-card--teal');
        $response->assertSee('larevion-home-team-card--blue');
        $response->assertSee('larevion-home-team-card--orange');
    }
}

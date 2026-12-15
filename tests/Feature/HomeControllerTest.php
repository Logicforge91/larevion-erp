<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomeControllerTest extends TestCase
{
    public function test_home_page_renders_portal_cards_with_tone_classes(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('edunexa-home-role-card--teal');
        $response->assertSee('edunexa-home-role-card--blue');
        $response->assertSee('edunexa-home-team-card--teal');
        $response->assertSee('edunexa-home-team-card--blue');
        $response->assertSee('edunexa-home-team-card--orange');
        $response->assertSee('Need a Laravel website?');
        $response->assertSee('Laravel services');
        $response->assertSee('logicforge073@gmail.com');
    }
}

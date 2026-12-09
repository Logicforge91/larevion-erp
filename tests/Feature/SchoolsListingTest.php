<?php

namespace Tests\Feature;

use Tests\TestCase;

class SchoolsListingTest extends TestCase
{
    public function test_the_schools_listing_exposes_common_management_controls(): void
    {
        $this->signInAs('super_admin');

        $response = $this->get('/schools');

        $response->assertSuccessful();
        $response->assertSee('Schools &amp; branches', false);
        $response->assertSee('Advanced filters');
        $response->assertSee('data-sort="name"', false);
        $response->assertSee('data-select-all', false);
        $response->assertSee('data-open-create', false);
        $response->assertSee('data-delete-record', false);
        $response->assertSee('data-confirm-accept', false);
        $response->assertSee('data-columns-toggle', false);
        $response->assertSee('data-export', false);
    }
}

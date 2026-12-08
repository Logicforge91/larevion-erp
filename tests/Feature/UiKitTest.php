<?php

namespace Tests\Feature;

use Tests\TestCase;

class UiKitTest extends TestCase
{
    public function test_the_ui_kit_exposes_the_common_component_patterns(): void
    {
        $response = $this->get('/ui-kit');

        $response->assertSuccessful();
        $response->assertSee('Common UI components');
        $response->assertSee('data-ui-table', false);
        $response->assertSee('data-modal-open', false);
        $response->assertSee('data-dropzone', false);
        $response->assertSee('data-calendar-view', false);
    }
}

<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/**
 * Every canonical component must render with minimal props. Lives in the
 * Unit suite (application booted, no database) so it stays fast.
 */
class DesignSystemComponentsTest extends TestCase
{
    public function test_every_component_renders_with_minimal_props(): void
    {
        $snippets = [
            'alert' => '<x-ui.alert variant="success">Saved</x-ui.alert>',
            'avatar' => '<x-ui.avatar name="Asha Rao" />',
            'checkbox' => '<x-ui.checkbox label="Agree" name="agree" />',
            'radio' => '<x-ui.radio label="Yes" name="ok" value="yes" />',
            'select' => '<x-ui.select label="Status" name="status" :options="[\'a\' => \'Active\']" />',
            'search' => '<x-ui.search name="q" />',
            'pagination' => '<x-ui.pagination :total="100" :currentPage="2" :lastPage="7" />',
            'toast' => '<x-ui.toast message="Done" type="success" />',
            'tabs' => '<x-ui.tabs :tabs="[[\'key\' => \'a\', \'label\' => \'A\']]" />',
            'dropdown' => '<x-ui.dropdown>Menu body</x-ui.dropdown>',
            'user-menu' => '<x-ui.user-menu name="Asha" role="Admin" />',
            'modal' => '<x-ui.modal title="Confirm">Body</x-ui.modal>',
            'table' => '<x-ui.table :columns="[[\'key\' => \'name\', \'label\' => \'Name\']]" :data="[]" />',
            'stat' => '<x-ui.stat label="Users" value="42" />',
            'kpi' => '<x-ui.kpi label="Users" value="42" />',
            'list' => '<x-ui.list :items="[[\'title\' => \'One\']]" />',
            'list-item' => '<x-ui.list-item title="One" />',
            'error-state' => '<x-ui.error-state />',
            'loading-state' => '<x-ui.loading-state />',
            'module-card' => '<x-edunexa.module-card label="Finance" href="/dashboard" />',
            'workspace-tile' => '<x-edunexa.workspace-tile label="Finance" href="/dashboard" />',
            'rd-metric-grid' => '<x-rd.metric-grid :metrics="[[\'value\' => \'3\', \'label\' => \'Open\', \'icon\' => \'inbox\']]" />',
            'rd-record-list' => '<x-rd.record-list :items="[[\'title\' => \'One\']]" />',
            'rd-record-dialog' => '<x-rd.record-dialog id="rd-test" action="/save" title="Record" />',
        ];

        foreach ($snippets as $name => $blade) {
            $html = Blade::render($blade);
            $this->assertNotSame('', trim($html), "Component {$name} rendered empty output");
        }
    }
}

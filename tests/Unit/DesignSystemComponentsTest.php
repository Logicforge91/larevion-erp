<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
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
            'unified-empty-state' => '<x-ui.empty-state title="Nothing here" />',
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

    public function test_error_summary_lists_all_errors_with_field_anchors(): void
    {
        $errors = new MessageBag([
            'login' => ['The login field is required.'],
            'school_slug' => ['The school workspace field is required.'],
        ]);

        view()->share('errors', $errors);

        $html = Blade::render('<x-ui.error-summary />');

        $this->assertStringContainsString('The login field is required.', $html);
        $this->assertStringContainsString('The school workspace field is required.', $html);
        $this->assertStringContainsString('href="#login"', $html);
        $this->assertStringContainsString('href="#school-slug"', $html);
        $this->assertStringContainsString('role="alert"', $html);
    }

    public function test_toast_uses_one_live_region_semantics_per_type(): void
    {
        $success = Blade::render('<x-ui.toast message="Done" type="success" />');

        $this->assertStringContainsString('role="status"', $success);
        $this->assertStringContainsString('aria-live="polite"', $success);
        $this->assertStringNotContainsString('role="alert"', $success);

        $error = Blade::render('<x-ui.toast message="Failed" type="error" />');

        $this->assertStringContainsString('role="alert"', $error);
        $this->assertStringNotContainsString('aria-live="polite"', $error);
    }

    public function test_kpi_exposes_final_value_to_assistive_technology(): void
    {
        $html = Blade::render('<x-ui.kpi label="Users" value="42" />');

        $this->assertStringContainsString('class="sr-only">42</span>', $html);
        $this->assertStringContainsString('aria-hidden="true"', $html);
    }

    public function test_state_components_expose_consistent_live_region_hooks(): void
    {
        $empty = Blade::render('<x-ui.empty-state title="Nothing here" />');
        $loading = Blade::render('<x-ui.loading-state />');
        $error = Blade::render('<x-ui.error-state retryLabel="Try again" />');

        $this->assertStringContainsString('data-ui-state="empty"', $empty);
        $this->assertStringContainsString('aria-live="polite"', $empty);
        $this->assertStringContainsString('data-ui-state="loading"', $loading);
        $this->assertStringContainsString('aria-live="polite"', $loading);
        $this->assertStringContainsString('data-ui-state="error"', $error);
        $this->assertStringContainsString('data-ui-retry', $error);
    }

    public function test_loading_state_supports_variants_and_busy_semantics(): void
    {
        $html = Blade::render('<x-ui.loading-state variant="table" rows="2" message="Loading records" />');

        $this->assertStringContainsString('ui-loading-state--table', $html);
        $this->assertStringContainsString('data-ui-loading-variant="table"', $html);
        $this->assertStringContainsString('aria-busy="true"', $html);
        $this->assertStringContainsString('Loading records', $html);
        $this->assertSame(2, substr_count($html, 'class="ui-skeleton"'));
    }

    public function test_error_and_empty_states_have_recovery_and_guidance_hooks(): void
    {
        $error = Blade::render('<x-ui.error-state />');
        $empty = Blade::render('<x-ui.empty-state action="Create a record" />');

        $this->assertStringContainsString('aria-live="assertive"', $error);
        $this->assertStringContainsString('data-ui-retry', $error);
        $this->assertStringContainsString('Try again', $error);
        $this->assertStringContainsString('Create a record', $empty);
    }

    public function test_progress_state_exposes_determinate_and_indeterminate_accessibility(): void
    {
        $determinate = Blade::render('<x-ui.progress value="42.5" label="Importing records" message="Almost there" />');
        $indeterminate = Blade::render('<x-ui.progress label="Preparing export" indeterminate="true" />');

        $this->assertStringContainsString('role="progressbar"', $determinate);
        $this->assertStringContainsString('aria-valuenow="42.5"', $determinate);
        $this->assertStringContainsString('width: 42.5%;', $determinate);
        $this->assertStringContainsString('Almost there', $determinate);
        $this->assertStringContainsString('ui-progress--indeterminate', $indeterminate);
        $this->assertStringContainsString('aria-valuetext="In progress"', $indeterminate);
        $this->assertStringNotContainsString('aria-valuenow=', $indeterminate);
    }

    public function test_error_state_supports_custom_retry_targets_and_loading_copy(): void
    {
        $html = Blade::render('<x-ui.error-state retryMode="event" retryTarget="records-panel" retryLoadingLabel="Loading records…" />');

        $this->assertStringContainsString('data-ui-retry-mode="event"', $html);
        $this->assertStringContainsString('data-ui-retry-target="records-panel"', $html);
        $this->assertStringContainsString('data-ui-retry-loading-label="Loading records…"', $html);
    }

    public function test_dialogs_are_hidden_from_assistive_technology_until_opened(): void
    {
        $modal = Blade::render('<x-ui.modal title="Confirm changes">Body</x-ui.modal>');
        $palette = Blade::render('<x-ui.command-palette />');

        $this->assertStringContainsString('aria-hidden="true"', $modal);
        $this->assertStringContainsString('inert', $modal);
        $this->assertStringContainsString('aria-label="Close Confirm changes"', $modal);
        $this->assertStringContainsString('aria-hidden="true"', $palette);
        $this->assertStringContainsString('inert', $palette);
    }

    public function test_data_tables_expose_table_header_and_sorting_semantics(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ui.table
                :columns="[['key' => 'name', 'label' => 'Name', 'sortable' => true]]"
                :data="[['id' => 7, 'name' => 'Asha Rao']]"
                sortable="true"
                sortColumn="name"
                sortDirection="desc"
                checkboxes="true"
            />
        BLADE);

        $this->assertStringContainsString('<th scope="col"', $html);
        $this->assertStringContainsString('aria-sort="descending"', $html);
        $this->assertStringContainsString('aria-label="Select row 7"', $html);
        $this->assertStringNotContainsString('role="grid"', $html);
    }

    public function test_workspace_theme_supports_system_mode_and_school_branding_tokens(): void
    {
        $html = Blade::render("@include('partials.workspace-theme', ['schoolBranding' => ['primary' => '#123456', 'secondary' => '#654321']])");

        $this->assertStringContainsString("'system', 'light', 'dark'", $html);
        $this->assertStringContainsString('--school-primary', $html);
        $this->assertStringContainsString('#123456', $html);
        $this->assertStringContainsString('#654321', $html);
    }
}

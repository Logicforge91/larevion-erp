<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

/**
 * Calm Command Center release 1: one canonical ui primitive set, no
 * bootstrap-variant or edunexa duplicates, and the shell innovation layer
 * (command palette + display preferences) present in the dashboard.
 */
class DesignSystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_canonical_badge_accepts_status_and_variant_apis(): void
    {
        $this->assertStringContainsString(
            'ui-badge--success',
            Blade::render('<x-ui.badge status="success">Active</x-ui.badge>')
        );
        $this->assertStringContainsString(
            'ui-badge--information',
            Blade::render('<x-ui.badge variant="primary">New</x-ui.badge>')
        );
        $this->assertStringContainsString(
            'href="/schools"',
            Blade::render('<x-ui.badge href="/schools">Schools</x-ui.badge>')
        );
    }

    public function test_canonical_button_renders_links_and_buttons(): void
    {
        $this->assertStringContainsString(
            'href="/schools/create"',
            Blade::render('<x-ui.button href="/schools/create">Add school</x-ui.button>')
        );
        $this->assertStringContainsString(
            'ui-button--danger',
            Blade::render('<x-ui.button variant="danger" type="submit">Delete</x-ui.button>')
        );
    }

    public function test_page_header_breadcrumb_and_empty_state_render(): void
    {
        $header = Blade::render('<x-ui.page-header title="Schools & branches" description="Manage schools." />');
        $this->assertStringContainsString('ui-page-header', $header);
        $this->assertStringContainsString('Schools &amp; branches', $header);

        $crumbs = Blade::render('<x-ui.breadcrumb :items="[\'Workspace\' => \'/dashboard\', \'Schools\' => null]" />');
        $this->assertStringContainsString('ui-breadcrumb', $crumbs);
        $this->assertStringContainsString('aria-current="page"', $crumbs);

        $empty = Blade::render('<x-ui.empty-state title="No records" description="None yet." />');
        $this->assertStringContainsString('ui-empty-state', $empty);
        $this->assertStringContainsString('No records', $empty);
    }

    public function test_filter_bar_drawer_loading_error_timeline_and_bulk_bar_render(): void
    {
        $filter = Blade::render('<x-ui.filter-bar searchName="search" />');
        $this->assertStringContainsString('data-cc-filter-bar', $filter);
        $this->assertStringContainsString('data-cc-saved-views', $filter);
        $this->assertStringContainsString('data-cc-save-view', $filter);

        $drawer = Blade::render('<x-ui.drawer id="help-panel" title="Help"><p>Details</p></x-ui.drawer>');
        $this->assertStringContainsString('data-cc-drawer', $drawer);
        $this->assertStringContainsString('data-cc-drawer-close="help-panel"', $drawer);

        $loading = Blade::render('<x-ui.loading-state rows="2" />');
        $this->assertStringContainsString('ui-skeleton', $loading);

        $error = Blade::render('<x-ui.error-state title="Failed" message="Try again." />');
        $this->assertStringContainsString('role="alert"', $error);
        $this->assertStringContainsString('Try again.', $error);

        $timeline = Blade::render('<x-ui.timeline :items="[[\'title\' => \'Approved\', \'meta\' => \'09:00\']]" />');
        $this->assertStringContainsString('ui-timeline__item', $timeline);
        $this->assertStringContainsString('Approved', $timeline);

        $bulk = Blade::render('<x-ui.bulk-bar :actions="[[\'key\' => \'export\', \'label\' => \'Export\']]" />');
        $this->assertStringContainsString('data-cc-bulk-bar', $bulk);
        $this->assertStringContainsString('data-cc-bulk-action="export"', $bulk);
    }

    public function test_retired_duplicate_components_are_gone(): void
    {
        foreach (['bootstrap-breadcrumbs', 'bootstrap-empty', 'bootstrap-stat', 'bootstrap-confirmation'] as $name) {
            $this->assertFileDoesNotExist(
                resource_path("views/components/ui/{$name}.blade.php"),
                "ui.{$name} must stay deleted; use the canonical ui.* replacement"
            );
        }

        foreach (['badge', 'button', 'card', 'card-header', 'card-body', 'input', 'empty-state', 'breadcrumb', 'kpi', 'alert', 'avatar', 'list', 'list-item', 'checkbox', 'radio', 'select', 'search', 'pagination', 'toast', 'modal', 'tabs', 'dropdown', 'table', 'user-menu'] as $name) {
            $this->assertFileDoesNotExist(
                resource_path("views/components/edunexa/{$name}.blade.php"),
                "edunexa.{$name} must stay deleted; use the canonical ui.{$name}"
            );
        }

        $needles = ['<x-ui.bootstrap-', '<x-edunexa.badge', '<x-edunexa.button', '<x-edunexa.card', '<x-edunexa.input', '<x-edunexa.empty-state', '<x-edunexa.breadcrumb', '<x-edunexa.kpi', '<x-edunexa.alert', '<x-edunexa.avatar', '<x-edunexa.list', '<x-edunexa.table', '<x-edunexa.modal', '<x-edunexa.select', '<x-edunexa.toast', '<x-edunexa.pagination', '<x-edunexa.checkbox', '<x-edunexa.radio', '<x-edunexa.search', '<x-edunexa.tabs', '<x-edunexa.dropdown', '<x-edunexa.user-menu'];
        $views = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views')));
        foreach ($views as $file) {
            if ($file->isDir() || ! str_ends_with($file->getPathname(), '.blade.php')) {
                continue;
            }
            $contents = (string) file_get_contents($file->getPathname());
            foreach ($needles as $needle) {
                $this->assertStringNotContainsString($needle, $contents, "{$file->getPathname()} still references {$needle}");
            }
        }
    }

    public function test_dashboard_shell_ships_command_palette_and_display_preferences(): void
    {
        $tenant = Tenant::create([
            'name' => 'Design System Tenant',
            'slug' => 'design-system-tenant',
            'status' => 'active',
        ]);
        $school = School::forceCreate([
            'name' => 'Design School',
            'tenant_id' => $tenant->id,
            'slug' => 'design-school',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($tenant);

        $user = User::forceCreate([
            'name' => 'Principal User',
            'email' => 'principal-design@example.test',
            'password' => 'password',
            'role' => 'principal',
            'school_id' => $school->id,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-cc-palette', false)
            ->assertSee('data-cc-palette-input', false)
            ->assertSee('data-cc-density-btn="compact"', false)
            ->assertSee('data-cc-motion-btn="reduced"', false)
            ->assertSee('data-cc-reset-layout', false);
    }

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

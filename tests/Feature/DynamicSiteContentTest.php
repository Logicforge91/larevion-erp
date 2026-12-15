<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\SiteContent;
use App\Models\Tenant;
use App\Models\User;
use App\Services\SuperAdminService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Public site copy (homepage, marketing pages, platform-owner page) must
 * come from the site_contents settings layer / live aggregates instead of
 * literals baked into routes and Blade templates.
 */
class DynamicSiteContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_shows_live_student_count_not_hardcoded_sample(): void
    {
        $tenant = Tenant::create(['name' => 'Home Preview Tenant', 'slug' => 'home-preview', 'status' => 'active']);
        $school = School::forceCreate([
            'name' => 'Preview School',
            'tenant_id' => $tenant->id,
            'slug' => 'preview-school',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);

        $rows = [];
        for ($i = 1; $i <= 257; $i++) {
            $rows[] = [
                'school_id' => $school->id,
                'admission_number' => 'ADM-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'first_name' => 'Student'.$i,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        DB::table('students')->insert($rows);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('257');
        $response->assertDontSee('1,248');
        $response->assertDontSee('8.4L');
        $response->assertDontSee('Sample workspace');
        $response->assertDontSee('Illustrative records only');
    }

    public function test_public_pages_render_config_defaults_when_database_has_no_content(): void
    {
        $this->get('/features')->assertOk()->assertSee('Everything your school needs');
        $this->get('/solutions')->assertOk()->assertSee('Built for every school');
        $this->get('/about')->assertOk()->assertSee('Make school management simpler');
        $this->get('/help')->assertOk()->assertSee('How can we help?');
        $this->get('/privacy')->assertOk()->assertSee('Privacy');
        $this->get('/terms')->assertOk()->assertSee('Platform terms');
        $this->get('/accessibility')->assertOk()->assertSee('Accessibility at EduNexa');
        $this->get('/pricing')->assertOk()->assertSee('Plans that grow with you')->assertSee('pricing-card', false)->assertSee('data-reveal', false);
        $this->get('/contact')->assertOk()->assertSee('Talk to our team');
        $this->get('/demo')->assertOk()->assertSee('See EduNexa in action');
        $this->get('/platform')->assertOk()->assertSee('Tenant and school network');
    }

    public function test_database_site_content_overrides_public_pages(): void
    {
        SiteContent::create(['key' => 'pages.features.title', 'value' => 'Custom Features Title', 'is_active' => true]);
        SiteContent::create(['key' => 'home.eyebrow', 'value' => 'CUSTOM LIVE EYEBROW', 'is_active' => true]);

        $this->get('/features')->assertOk()->assertSee('Custom Features Title')->assertDontSee('Everything your school needs');
        $this->get('/')->assertOk()->assertSee('CUSTOM LIVE EYEBROW');
    }

    public function test_brand_name_comes_from_application_config(): void
    {
        config(['app.name' => 'Acme Schools']);

        $this->get('/')->assertOk()->assertSee('Acme Schools')->assertSee('One Acme Schools.');
    }

    public function test_super_admin_can_edit_website_content_from_settings(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        app(SuperAdminService::class)->ensureRole();
        $admin->assignRole(SuperAdminService::ROLE);

        $this->actingAs($admin)
            ->get(route('super-admin.module', ['module' => 'settings']))
            ->assertOk()
            ->assertSee('Website content');

        $settingsUrl = route('super-admin.module', ['module' => 'settings']);

        $this->actingAs($admin)
            ->from($settingsUrl)
            ->patch(route('super-admin.site-content.update'), [
                'values' => [
                    'pages.features.title' => 'Edited By Admin',
                    'pages.features.cards' => json_encode([['Admin Card Heading', 'Admin card copy.', null]]),
                ],
            ])
            ->assertRedirect($settingsUrl);

        $this->assertDatabaseHas('site_contents', ['key' => 'pages.features.title']);

        $this->get('/features')->assertOk()->assertSee('Edited By Admin')->assertSee('Admin Card Heading');
    }

    public function test_site_content_update_rejects_invalid_json_for_list_fields(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        app(SuperAdminService::class)->ensureRole();
        $admin->assignRole(SuperAdminService::ROLE);

        $this->actingAs($admin)
            ->from(route('super-admin.module', ['module' => 'settings']))
            ->patch(route('super-admin.site-content.update'), [
                'values' => ['pages.features.cards' => 'not json at all'],
            ])
            ->assertSessionHasErrors('values.pages.features.cards');
    }

    public function test_guests_cannot_edit_website_content(): void
    {
        $this->patch(route('super-admin.site-content.update'), [
            'values' => ['pages.features.title' => 'Guest Edit'],
        ])->assertStatus(302);

        $this->assertDatabaseMissing('site_contents', ['key' => 'pages.features.title']);
    }

    public function test_platform_owner_page_uses_dynamic_capabilities(): void
    {
        SiteContent::create([
            'key' => 'platform_owner.capabilities',
            'value' => [['school', 'purple', 'Custom Capability', 'Custom capability copy.']],
            'is_active' => true,
        ]);

        $this->get('/platform')
            ->assertOk()
            ->assertSee('Custom Capability')
            ->assertSee('Custom capability copy.')
            ->assertDontSee('Tenant and school network');
    }
}

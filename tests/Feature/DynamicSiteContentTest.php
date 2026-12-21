<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\SiteContent;
use App\Models\Tenant;
use App\Services\SiteContentService;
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

    public function test_home_page_formats_fee_preview_from_invoice_currency(): void
    {
        $tenant = Tenant::create(['name' => 'Currency Preview Tenant', 'slug' => 'currency-preview', 'status' => 'active']);
        $school = School::forceCreate([
            'name' => 'Currency Preview School',
            'tenant_id' => $tenant->id,
            'slug' => 'currency-preview-school',
            'status' => 'active',
            'currency' => 'USD',
            'timezone' => 'UTC',
        ]);
        $studentId = DB::table('students')->insertGetId([
            'school_id' => $school->id,
            'admission_number' => 'CUR-0001',
            'first_name' => 'Currency',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('fee_invoices')->insert([
            'school_id' => $school->id,
            'student_id' => $studentId,
            'invoice_number' => 'CUR-INV-0001',
            'due_date' => now()->toDateString(),
            'subtotal' => 1250,
            'discount' => 0,
            'total' => 1250,
            'amount_paid' => 1250,
            'currency' => 'USD',
            'status' => 'paid',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('$1.3K')
            ->assertDontSee('₹1.3K');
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
        $this->get('/platform')->assertStatus(301)->assertRedirect('/login?module=platform');
    }

    public function test_database_site_content_overrides_public_pages(): void
    {
        SiteContent::create(['key' => 'pages.features.title', 'value' => 'Custom Features Title', 'is_active' => true]);
        SiteContent::create(['key' => 'home.eyebrow', 'value' => 'CUSTOM LIVE EYEBROW', 'is_active' => true]);

        $this->get('/features')->assertOk()->assertSee('Custom Features Title')->assertDontSee('Everything your school needs');
        $this->get('/')->assertOk()->assertSee('CUSTOM LIVE EYEBROW');
    }

    public function test_database_site_content_overrides_feature_detail_pages(): void
    {
        app(SiteContentService::class)->setMany([
            'features.admissions.title' => 'Admissions configured by the platform team',
            'features.admissions.summary' => 'A live, school-specific admissions workflow.',
        ]);

        $this->get('/features/admissions')
            ->assertOk()
            ->assertSee('Admissions configured by the platform team')
            ->assertSee('A live, school-specific admissions workflow.')
            ->assertDontSee('Admissions & student records');
    }

    public function test_brand_name_comes_from_application_config(): void
    {
        config(['app.name' => 'Acme Schools']);

        $this->get('/')->assertOk()->assertSee('Acme Schools')->assertSee('One Acme Schools.');
    }

    public function test_platform_role_has_no_separate_home_page(): void
    {
        $this->get('/platform')->assertStatus(301)->assertRedirect('/login?module=platform');
    }
}

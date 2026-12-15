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

    public function test_home_page_primary_navigation_links_to_every_marketing_page(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        foreach (['website.features', 'website.solutions', 'website.pricing', 'website.about', 'website.help-center', 'website.demo'] as $route) {
            $response->assertSee(route($route), false);
        }
        $response->assertSee(route('website.status'), false);
        $response->assertSee(route('website.accessibility'), false);
        $response->assertSee('/login?module=platform', false);
        $response->assertSee(route('school.register'), false);
    }

    public function test_home_page_portal_finder_is_wired_for_search_and_filters(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('data-portal-finder', false);
        $response->assertSee('data-portal-search', false);
        $response->assertSee('data-portal-filter="learner"', false);
        $response->assertSee('data-portal-filter="team"', false);
        $response->assertSee('data-portal-group="learner"', false);
        $response->assertSee('data-portal-group="team"', false);
        $response->assertSee('data-portal-empty', false);
    }

    public function test_public_subpages_share_the_unified_header_and_footer(): void
    {
        // /pricing is covered by DynamicSiteContentTest (it needs a database).
        foreach (['/features', '/solutions', '/about', '/help', '/status', '/contact', '/demo'] as $path) {
            $response = $this->get($path);

            $response->assertStatus(200, $path);
            $response->assertSee('edunexa-home-header', false);
            $response->assertSee('site-footer', false);
            $response->assertSee(route('website.pricing'), false);
        }
    }

    public function test_sitemap_xml_lists_public_pages(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $response->assertSee('<urlset', false);
        $response->assertSee(route('website.pricing'), false);
        $response->assertSee(route('website.features'), false);
        $response->assertSee(route('website.schools'), false);
        $response->assertSee(route('website.feature', 'fees'), false);
    }

    public function test_demo_page_shows_selected_plan_from_pricing(): void
    {
        $response = $this->get('/demo?plan=Gold%20Plan');

        $response->assertStatus(200);
        $response->assertSee('Gold Plan');
        $response->assertSee('name="plan" value="Gold Plan"', false);
    }

    public function test_home_page_renders_faq_section(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Questions, answered');
        $response->assertSee('How do I sign in to my school?');
        $response->assertSee('FAQPage', false);
    }

    public function test_feature_detail_pages_render_for_every_homepage_feature(): void
    {
        foreach (['admissions', 'academics', 'fees', 'hr-payroll', 'library-transport', 'communication'] as $slug) {
            $response = $this->get('/features/'.$slug);

            $response->assertStatus(200, $slug);
            $response->assertSee('feature-layout', false);
            $response->assertSee(route('website.demo'), false);
        }

        $this->get('/features/does-not-exist')->assertStatus(404);
    }

    public function test_homepage_feature_cards_link_to_detail_pages(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        foreach (['admissions', 'academics', 'fees', 'hr-payroll', 'library-transport', 'communication'] as $slug) {
            $response->assertSee(route('website.feature', $slug), false);
        }
    }

    public function test_legacy_public_urls_permanently_redirect_to_restful_paths(): void
    {
        $this->get('/book-demo')->assertStatus(301)->assertRedirect('/demo');
        $this->get('/help-center')->assertStatus(301)->assertRedirect('/help');
        $this->get('/platform-owner')->assertStatus(301)->assertRedirect('/platform');
        $this->get('/register-school')->assertStatus(301)->assertRedirect('/schools/register');
    }

    public function test_every_public_page_uses_the_standardized_section_themed_header(): void
    {
        // /pricing is themed by the same mechanism but needs a database,
        // so it is covered end-to-end by DynamicSiteContentTest in CI.
        $sections = [
            '/' => 'site-header--home',
            '/features' => 'site-header--features',
            '/features/fees' => 'site-header--feature-fees',
            '/features/admissions' => 'site-header--feature-admissions',
            '/solutions' => 'site-header--solutions',
            '/about' => 'site-header--about',
            '/help' => 'site-header--help',
            '/contact' => 'site-header--contact',
            '/demo' => 'site-header--demo',
            '/status' => 'site-header--status',
            '/schools' => 'site-header--schools',
        ];

        foreach ($sections as $path => $themeClass) {
            $response = $this->get($path);

            $response->assertStatus(200, $path);
            $response->assertSee('site-header '.$themeClass, false);
            $response->assertSee('site-footer--'.str_replace('site-header--', '', $themeClass), false);
            $response->assertSee('data-section=', false);
            $response->assertSee('site-footer', false);
        }
    }

    public function test_subpages_load_inter_and_social_image(): void
    {
        foreach (['/', '/features', '/features/fees', '/about', '/status'] as $path) {
            $response = $this->get($path);

            $response->assertStatus(200, $path);
            $response->assertSee('fonts.googleapis.com', false);
            $response->assertSee(asset('og-image.png'), false);
        }

        $this->get('/features/fees')->assertSee('BreadcrumbList', false);
        $this->get('/about')->assertSee('site-breadcrumb', false)->assertSee('Organization', false);
    }

    public function test_features_hub_links_to_every_feature_detail_page(): void
    {
        $response = $this->get('/features');

        $response->assertStatus(200);
        foreach (['admissions', 'academics', 'fees', 'hr-payroll', 'library-transport', 'communication'] as $slug) {
            $response->assertSee(route('website.feature', $slug), false);
        }
    }

    public function test_legal_pages_end_with_a_next_step_cta(): void
    {
        $this->get('/privacy')->assertStatus(200)->assertSee('Questions about this policy?');
    }

    public function test_home_page_has_advanced_ux_hooks(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('data-home-progress', false);
        $response->assertSee('data-site-nav-toggle', false);
        $response->assertSee('data-countup', false);
        $response->assertSee('data-reveal', false);
        $response->assertSee('data-home-tilt', false);
        $response->assertSee('href="#features"', false);
        $response->assertSee('id="site-main-nav"', false);
    }

    public function test_linked_public_pages_have_advanced_ux_hooks(): void
    {
        foreach (['/features', '/about', '/help', '/contact', '/demo', '/status', '/features/fees'] as $path) {
            $response = $this->get($path);

            $response->assertStatus(200, $path);
            $response->assertSee('data-reveal', false);
        }

        $this->get('/status')
            ->assertStatus(200)
            ->assertSee('status-pill', false)
            ->assertSee('status-banner', false)
            ->assertSee('Operational');

        $this->get('/contact')
            ->assertStatus(200)
            ->assertSee('enquiry-submit', false)
            ->assertSee('enquiry-hint', false);

        $this->get('/features/fees')
            ->assertStatus(200)
            ->assertSee('feature-hero', false)
            ->assertSee('feature-highlight-card', false);
    }

    public function test_linked_pages_duplicate_the_home_brand_elements(): void
    {
        foreach (['/features', '/about', '/help', '/status', '/features/fees'] as $path) {
            $response = $this->get($path);

            $response->assertStatus(200, $path);
            $response->assertSee('home-spectrum-ribbon', false);
            $response->assertSee('data-home-announcement', false);
            $response->assertSee('edunexa-home-kicker', false);
        }

    }

    public function test_auth_pages_share_the_home_design_system(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('home-spectrum-ribbon', false);
        $response->assertSee('en-preview', false);
        $response->assertSee('en-home-link', false);
        $response->assertSee('Back to home');
        $response->assertSee('Fraunces', false);
        $response->assertSee('Welcome back');
        $response->assertSee('skip-link', false);
        $response->assertSee('href="#content"', false);
        $response->assertSee('id="content"', false);
        $response->assertSee('en-workspace-select-field', false);
        $response->assertSee('en-workspace-grid--login', false);
        $response->assertSee('login-tab-workspace', false);
        $response->assertSee('login-panel-workspace', false);
        $response->assertSee('data-en-login-tab="signin"', false);
        $response->assertSee('data-en-login-goto="signin"', false);
    }

    public function test_footer_has_cta_row_and_utility_bar(): void
    {
        $this->get('/about')
            ->assertStatus(200)
            ->assertSee('site-footer__cta-row', false)
            ->assertSee('site-footer__bottom', false)
            ->assertSee(route('website.sitemap'), false)
            ->assertSee('Back to top');
    }

    public function test_linked_pages_have_on_this_page_anchor_navigation(): void
    {
        $this->get('/privacy')
            ->assertStatus(200)
            ->assertSee('page-toc', false)
            ->assertSee('href="#scope-and-purpose"', false)
            ->assertSee('id="scope-and-purpose"', false)
            ->assertSee('href="#rights-and-responsibilities"', false);

        $this->get('/accessibility')
            ->assertStatus(200)
            ->assertSee('href="#keyboard-navigation"', false)
            ->assertSee('id="keyboard-navigation"', false);
    }

    public function test_mfa_challenge_uses_six_box_entry_and_expires_back_to_login(): void
    {
        $this->withSession(['auth.pending_user_id' => 1])
            ->get(route('auth.challenge'))
            ->assertStatus(200)
            ->assertSee('en-otp-boxes', false)
            ->assertSee('Digit 1 of 6', false)
            ->assertSee('name="code"', false);
    }

    public function test_mfa_challenge_without_pending_sign_in_redirects_to_login(): void
    {
        $this->get(route('auth.challenge'))
            ->assertRedirect(route('login'));
    }

    public function test_home_page_pricing_anchor_targets_the_plans_strip(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('id="pricing"', false);
        $response->assertSee(route('website.pricing'), false);
    }

    public function test_public_schools_page_matches_home_schools_anchor(): void
    {
        $this->get('/schools')
            ->assertStatus(200)
            ->assertSee('Find your school')
            ->assertSee('site-header--schools', false)
            ->assertSee('site-footer--schools', false)
            ->assertSee(route('school.register'), false)
            ->assertSee(route('website.pricing'), false);

        $this->get('/')->assertSee('id="schools"', false);
        $this->assertSame('/schools?workspace=platform', route('website.schools', ['workspace' => 'platform'], false));
    }

    public function test_home_anchor_urls_redirect_to_dedicated_pages(): void
    {
        $portals = $this->get('/portals');
        $portals->assertStatus(301);
        $this->assertStringEndsWith('/#portals', $portals->headers->get('Location') ?? '');

        $this->get('/faq')->assertStatus(301)->assertRedirect('/help');
        $this->get('/find-your-school')->assertStatus(301)->assertRedirect('/schools');
    }

    public function test_auth_flow_pages_have_accessible_form_hooks(): void
    {
        $this->get('/invitations/accept')
            ->assertStatus(200)
            ->assertSee('data-en-password-toggle', false)
            ->assertSee('invitee-token-hint', false);

        $this->get('/reset-password/test-token')
            ->assertStatus(200)
            ->assertSee('password-confirmation', false)
            ->assertSee('data-en-password-toggle', false);
    }

    public function test_pages_declare_their_section_for_accent_tokens(): void
    {
        $this->get('/')->assertStatus(200)
            ->assertSee('<body class="edunexa-home" data-section="home">', false)
            ->assertSee('home-spectrum-ribbon', false)
            ->assertSee('01 · Features', false);
        $this->get('/about')->assertStatus(200)->assertSee('data-section="about"', false);
        $this->get('/features/fees')->assertStatus(200)->assertSee('data-section="feature-fees"', false);
        $this->get('/status')->assertStatus(200)->assertSee('data-section="status"', false);
        $this->get('/schools')->assertStatus(200)->assertSee('data-section="schools"', false);
    }

    public function test_platform_role_has_no_separate_home_page(): void
    {
        $this->get('/platform')->assertStatus(301)->assertRedirect('/login?module=platform');
        $this->get('/platform-owner')->assertStatus(301);
    }
}

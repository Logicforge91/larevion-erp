<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\SchoolBranding;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicSchoolHomepageTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_public_school_homepage_renders_configured_stories_and_faqs(): void
    {
        $tenant = Tenant::query()->create([
            'name' => 'Public Homepage Test Tenant',
            'slug' => 'public-homepage-'.Str::lower(Str::random(8)),
            'status' => 'active',
        ]);
        $school = School::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Riverside Academy',
            'slug' => 'riverside-academy',
        ]);
        SchoolBranding::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'settings' => [
                'tagline' => 'Learning that stays with you.',
                'testimonials' => [
                    [
                        'quote' => 'Our child feels known, challenged and supported every day.',
                        'name' => 'Maya Perera',
                        'role' => 'Parent of Grade 5 learner',
                    ],
                    [
                        'quote' => '',
                        'name' => 'This empty story must stay hidden',
                    ],
                ],
                'faqs' => [
                    [
                        'question' => 'How do we arrange a school visit?',
                        'answer' => 'Send an enquiry and the admissions team will arrange a suitable time.',
                    ],
                    [
                        'question' => 'This incomplete question must stay hidden',
                    ],
                ],
                'admissions_timeline' => [
                    [
                        'title' => 'Meet the admissions team',
                        'date' => 'Now open',
                        'description' => 'Bring your questions and discover the right next step for your learner.',
                    ],
                ],
                'open_house' => [
                    'title' => 'Spring open morning',
                    'date' => now()->addDays(30)->toDateString(),
                    'note' => 'Tour the campus and meet our teaching team.',
                ],
            ],
        ]);

        $response = $this->get('/school-site/'.$school->slug);

        $response->assertStatus(200);
        $response->assertSee('Learning that stays with you.');
        $response->assertSee('Our child feels known, challenged and supported every day.');
        $response->assertSee('How do we arrange a school visit?');
        $response->assertSee('Send an enquiry and the admissions team will arrange a suitable time.');
        $response->assertSee('Meet the admissions team');
        $response->assertSee('Spring open morning');
        $response->assertSee('"@type":"FAQPage"', false);
        $response->assertDontSee('This empty story must stay hidden');
        $response->assertDontSee('This incomplete question must stay hidden');
    }

    public function test_platform_homepage_exposes_portal_finder_controls(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('data-portal-finder', false);
        $response->assertSee('Search by role or workspace');
        $response->assertSee('data-portal-filter="learner"', false);
    }
}

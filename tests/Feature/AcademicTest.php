<?php

namespace Tests\Feature;

use App\Models\Scopes\TenantScope;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_academic_management_screens_render(): void
    {
        $this->signInAs('school_admin');

        $screens = [
            [route('school-admin.academics.index'), 'Academic year'],
            [route('school-admin.academics.screen', ['screen' => 'terms']), 'Terms'],
            [route('school-admin.academics.screen', ['screen' => 'classes']), 'Classes'],
            [route('school-admin.academics.screen', ['screen' => 'sections']), 'Sections'],
            [route('school-admin.academics.screen', ['screen' => 'subjects']), 'Subjects'],
            [route('school-admin.academics.screen', ['screen' => 'allocation']), 'Subject allocation'],
            [route('school-admin.academics.screen', ['screen' => 'curriculum']), 'Curriculum'],
            [route('school-admin.academics.screen', ['screen' => 'calendar']), 'Academic calendar'],
            [route('school-admin.academics.screen', ['screen' => 'promotion']), 'Student promotion'],
        ];

        foreach ($screens as [$url, $heading]) {
            $response = $this->get($url);

            $response->assertSuccessful();
            $response->assertSee($heading, false);
            $response->assertSee('Academics', false);
        }
    }

    public function test_academic_screens_expose_the_requested_management_data(): void
    {
        $this->signInAs('school_admin');

        $response = $this->get(route('school-admin.academics.screen', ['screen' => 'promotion']));

        $response->assertSuccessful();
        foreach (['Source class', 'Destination class', 'Promotion workflow', 'Eligibility', 'Review promotion'] as $content) {
            $response->assertSee($content, false);
        }

        $response = $this->get(route('school-admin.academics.screen', ['screen' => 'curriculum']));
        foreach (['Overall completion', '0%', 'No curriculum units configured'] as $content) {
            $response->assertSee($content, false);
        }
    }

    public function test_class_and_teacher_allocation_screens_have_api_connected_forms(): void
    {
        $this->seed();
        $user = User::withoutGlobalScope(TenantScope::class)->where('email', config('portals.demo_credentials.school_admin.email'))->firstOrFail();
        $this->actingAs($user);
        app(TenantContext::class)->set($user->school()->withoutGlobalScope(TenantScope::class)->firstOrFail()->tenant);

        $this->get(route('school-admin.academics.screen', ['screen' => 'classes']))
            ->assertSuccessful()
            ->assertSee('data-academic-create="class"', false)
            ->assertSee('class-create-panel', false);

        app(TenantContext::class)->set($user->school()->withoutGlobalScope(TenantScope::class)->firstOrFail()->tenant);
        $this->get(route('school-admin.academics.screen', ['screen' => 'allocation']))
            ->assertSuccessful()
            ->assertSee('data-academic-create="allocation"', false)
            ->assertSee('/api/v1/teacher-allocations', false);
    }
}

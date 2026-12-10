<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalViewContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_library_renders_without_live_library_records(): void
    {
        $this->actingAs(User::factory()->make(['role' => 'student']))
            ->withoutMiddleware()
            ->get(route('student.screen', ['screen' => 'library']))
            ->assertSuccessful()
            ->assertSee('Search by title, author or ISBN', false)
            ->assertSee('No library books found', false)
            ->assertSee('No issued books', false);
    }

    public function test_student_calendar_renders_without_live_events_or_holidays(): void
    {
        $this->actingAs(User::factory()->make(['role' => 'student']))
            ->withoutMiddleware()
            ->get(route('student.screen', ['screen' => 'calendar']))
            ->assertSuccessful()
            ->assertSee('No academic events', false)
            ->assertSee('No holidays published', false);
    }
}

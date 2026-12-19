<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\SchoolEvent;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\Operations\ScreenDataService;
use App\Support\SchoolWorkspace;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DebugNavTest extends TestCase
{
    use RefreshDatabase;

    public function test_debug_screen_data_service(): void
    {
        $tenant = Tenant::create([
            'name' => 'Events Test Tenant',
            'slug' => 'events-test',
            'status' => 'active',
        ]);
        $school = School::forceCreate([
            'name' => 'Greenwood Academy',
            'tenant_id' => $tenant->id,
            'slug' => 'ev-greenwood',
            'status' => 'active',
        ]);
        app(TenantContext::class)->set($tenant);

        $admin = User::forceCreate([
            'name' => 'School Admin',
            'email' => 'admin@example.test',
            'password' => 'password',
            'role' => 'school_admin',
            'school_id' => $school->id,
            'is_active' => true,
        ]);
        TenantMembership::forceCreate([
            'tenant_id' => $tenant->id,
            'user_id' => $admin->id,
            'role' => 'school_admin',
            'status' => 'active',
        ]);

        $this->actingAs($admin);

        SchoolEvent::forceCreate([
            'school_id' => $school->id,
            'title' => 'Science Exhibition',
            'category' => 'academic',
            'event_date' => now()->addWeek()->toDateString(),
            'status' => SchoolEvent::STATUS_PUBLISHED,
        ]);

        // Call ScreenDataService directly with the school
        $schoolFromWs = app(SchoolWorkspace::class)->current();
        dump('school exists: '.var_export($schoolFromWs->exists, true));
        dump('school id: '.$schoolFromWs->getKey());

        $data = app(ScreenDataService::class)->data('events', 'create-event', $schoolFromWs);
        dump('evEvents count: '.count($data['evEvents'] ?? []));
        foreach (($data['evEvents'] ?? []) as $e) {
            dump('event: '.$e->title.' (id='.$e->id.', school_id='.$e->school_id.')');
        }

        $this->assertTrue(true);
    }
}

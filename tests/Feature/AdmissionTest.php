<?php

namespace Tests\Feature;

use App\Models\AdmissionApplication;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admission_screens_render_with_the_expected_workflows(): void
    {
        $this->signInAs('school_admin');

        $screens = [
            [route('school-admin.admissions.index'), 'Admission dashboard'],
            [route('school-admin.admissions.screen', ['screen' => 'enquiries']), 'Enquiry list'],
            [route('school-admin.admissions.enquiries.create'), 'Create enquiry'],
            [route('school-admin.admissions.screen', ['screen' => 'applications']), 'Application list'],
            [route('school-admin.admissions.create'), 'Create application'],
            [route('school-admin.admissions.details', ['application' => 'APP-2026-0042']), 'Application details'],
            [route('school-admin.admissions.screen', ['screen' => 'approvals']), 'Admission approval'],
            [route('school-admin.admissions.receipt', ['application' => 'APP-2026-0042']), 'Application receipt'],
            [route('school-admin.admissions.screen', ['screen' => 'waiting-list']), 'Waiting list'],
        ];

        foreach ($screens as [$url, $heading]) {
            $response = $this->get($url);

            $response->assertSuccessful();
            $response->assertSee($heading, false);
            $response->assertSee('Admission', false);
        }
    }

    public function test_the_application_form_exposes_the_configurable_five_step_workflow(): void
    {
        $this->signInAs('school_admin');

        $response = $this->get(route('school-admin.admissions.create'));

        $response->assertSuccessful();
        foreach (['Personal', 'Guardian', 'Academic', 'Documents', 'Review', 'First name', 'Blood group', 'Upload student photo', 'Save draft', 'Save &amp; continue', 'School-configured form'] as $content) {
            $response->assertSee($content, false);
        }
    }

    public function test_school_admin_can_save_an_admission_enquiry_from_the_web_form(): void
    {
        $school = School::query()->create([
            'name' => 'Test Academy',
            'slug' => 'test-academy',
            'status' => 'active',
            'currency' => 'INR',
        ]);
        $admin = User::factory()->create([
            'school_id' => $school->id,
            'role' => 'school_admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('school-admin.admissions.enquiries.store'), [
            'first_name' => 'Aarav',
            'last_name' => 'Perera',
            'guardian_contact' => '+94 77 123 4567',
            'class_name' => 'Grade 1',
            'source' => 'Website',
            'follow_up_at' => now()->addDay()->toDateString(),
            'notes' => 'Requested an admissions call.',
        ]);

        $response->assertRedirect(route('school-admin.admissions.screen', ['screen' => 'enquiries']));
        $response->assertSessionHas('status', 'Enquiry saved to the admissions queue.');
        $this->assertDatabaseHas('admission_enquiries', [
            'school_id' => $school->id,
            'name' => 'Aarav Perera',
            'contact' => '+94 77 123 4567',
            'status' => 'new',
        ]);
    }

    public function test_school_admin_can_save_an_admission_application_draft_from_the_wizard(): void
    {
        $school = School::query()->create([
            'name' => 'Draft Academy',
            'slug' => 'draft-academy',
            'status' => 'active',
            'currency' => 'INR',
        ]);
        $admin = User::factory()->create([
            'school_id' => $school->id,
            'role' => 'school_admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('school-admin.admissions.applications.store'), [
            '_action' => 'draft',
            'first_name' => 'Draft',
            'last_name' => 'Applicant',
        ]);

        $application = AdmissionApplication::query()->where('school_id', $school->id)->firstOrFail();

        $response
            ->assertRedirect(route('school-admin.admissions.details', ['application' => $application->application_number]))
            ->assertSessionHas('status', 'Application draft saved.');
        $this->assertSame('draft', $application->status);
        $this->assertSame('Draft', $application->first_name);
    }
}

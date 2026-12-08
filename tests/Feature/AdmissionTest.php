<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdmissionTest extends TestCase
{
    public function test_admission_screens_render_with_the_expected_workflows(): void
    {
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
        $response = $this->get(route('school-admin.admissions.create'));

        $response->assertSuccessful();
        foreach (['Personal', 'Guardian', 'Academic', 'Documents', 'Review', 'First name', 'Blood group', 'Upload student photo', 'Save draft', 'Save &amp; continue', 'School-configured form'] as $content) {
            $response->assertSee($content, false);
        }
    }
}

<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\DocumentTemplate;
use App\Models\School;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\CertificateService;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Certificates & ID cards gap-fill: the Operations screens (template
 * builder, student selection, preview/download, generation, ID bulk
 * generation/printing) are wired to the pre-existing CertificateService /
 * IdCardService and DocumentLibraryController routes, replacing generic
 * WorkspaceRecord JSON. Permissions pre-exist (certificates.view/generate,
 * id-cards.view, documents.manage_templates).
 */
class CertificatesIdCardsTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private School $school;

    private School $otherSchool;

    private User $admin;

    private User $teacher;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Certificates Test Tenant',
            'slug' => 'cert-test',
            'status' => 'active',
        ]);
        $this->school = School::forceCreate([
            'name' => 'Greenwood Academy',
            'tenant_id' => $this->tenant->id,
            'slug' => 'cert-greenwood',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        $this->otherSchool = School::forceCreate([
            'name' => 'Riverdale School',
            'tenant_id' => $this->tenant->id,
            'slug' => 'cert-riverdale',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($this->tenant);

        $this->admin = $this->userFor('school_admin', 'admin@example.test', 'School Admin');
        $this->teacher = $this->userFor('teacher', 'teacher@example.test', 'Meena Teacher');
        $this->student = $this->studentFor(1, 'Asha Verma');
    }

    private function userFor(string $role, string $email, string $name, ?School $school = null): User
    {
        $user = User::forceCreate([
            'name' => $name,
            'email' => $email,
            'password' => 'password',
            'role' => $role,
            'school_id' => ($school ?? $this->school)->id,
            'is_active' => true,
        ]);
        TenantMembership::forceCreate([
            'tenant_id' => $this->tenant->id,
            'user_id' => $user->id,
            'role' => $role,
            'status' => 'active',
        ]);

        return $user;
    }

    private function studentFor(int $n, string $name, ?School $school = null): Student
    {
        [$first, $last] = explode(' ', $name, 2);

        return Student::forceCreate([
            'school_id' => ($school ?? $this->school)->id,
            'admission_number' => 'ADM-C'.$n,
            'first_name' => $first,
            'last_name' => $last,
            'class_name' => 'Class 6',
            'section' => 'A',
            'status' => 'active',
        ]);
    }

    private function templateFor(string $code, string $type = 'certificate'): DocumentTemplate
    {
        return DocumentTemplate::forceCreate([
            'tenant_id' => $this->tenant->id,
            'school_id' => $this->school->id,
            'created_by' => $this->admin->id,
            'updated_by' => $this->admin->id,
            'code' => $code,
            'name' => ucfirst(str_replace('-', ' ', $code)).' Template',
            'type' => $type,
            'status' => 'active',
            'content' => ['title' => 'Certificate of Character', 'body' => 'Awarded for good conduct.', 'footer' => 'Greenwood Academy'],
            'version' => 1,
        ]);
    }

    public function test_template_builder_creates_school_template_via_web_route(): void
    {
        $this->actingAs($this->admin)
            ->post(route('school-admin.document-templates.store'), [
                'code' => 'bonafide-cert',
                'name' => 'Bonafide Certificate',
                'type' => 'certificate',
                'content' => ['title' => 'Bonafide Certificate', 'body' => 'This certifies the student.', 'footer' => 'Office'],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('document_templates', [
            'school_id' => $this->school->id,
            'code' => 'bonafide-cert',
            'type' => 'certificate',
            'status' => 'active',
            'version' => 1,
        ]);
    }

    public function test_certificate_generation_numbers_sequences_and_is_idempotent(): void
    {
        $service = app(CertificateService::class);
        $template = $this->templateFor('character-cert');

        $first = $service->generate($this->school, $this->student, $this->admin, [
            'certificate_type' => 'character',
            'template_id' => $template->id,
            'idempotency_key' => 'cert-test-key-1',
        ]);

        $this->assertSame('CHARACTER-'.now()->year.'-000001', $first->certificate_number);
        $this->assertSame($this->student->id, $first->student_id);
        $this->assertSame('pending', $first->status);
        $code = $first->getAttribute('verification_code');
        $this->assertIsString($code);
        $this->assertNotEmpty($code);

        // Same idempotency key returns the existing certificate.
        $repeat = $service->generate($this->school, $this->student, $this->admin, [
            'certificate_type' => 'character',
            'template_id' => $template->id,
            'idempotency_key' => 'cert-test-key-1',
        ]);
        $this->assertTrue($first->is($repeat));
        $this->assertSame(1, Certificate::query()->where('school_id', $this->school->id)->count());

        $second = $service->generate($this->school, $this->student, $this->admin, [
            'certificate_type' => 'character',
            'idempotency_key' => 'cert-test-key-2',
        ]);
        $this->assertSame('CHARACTER-'.now()->year.'-000002', $second->certificate_number);

        // Verification rejects unknown codes and confirms issued certificates.
        // (With the sync queue the PDF job may already have issued the first
        // certificate, so force the status defensively before verifying.)
        $this->assertNull($service->verify(str_repeat('x', 40)));
        // Query update avoids persisting the transient verification_code attribute.
        Certificate::query()->whereKey($first->id)->update(['status' => 'issued']);
        $verified = $service->verify($code);
        $this->assertNotNull($verified);
        $this->assertTrue($first->is($verified));

        // Cross-school students cannot be certified under this school.
        $otherStudent = $this->studentFor(9, 'Other Student', $this->otherSchool);
        try {
            $service->generate($this->school, $otherStudent, $this->admin, [
                'certificate_type' => 'character',
                'idempotency_key' => 'cert-test-key-3',
            ]);
            $this->fail('Cross-school certificate generation should have failed.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            $this->assertSame(2, Certificate::query()->where('school_id', $this->school->id)->count());
        }
    }

    public function test_web_generate_route_creates_certificate_record(): void
    {
        $template = $this->templateFor('transfer-cert');

        $this->actingAs($this->admin)
            ->post(route('school-admin.certificates.generate'), [
                'student_id' => $this->student->id,
                'template_id' => $template->id,
                'certificate_type' => 'transfer',
                'issued_on' => now()->toDateString(),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('certificates', [
            'school_id' => $this->school->id,
            'student_id' => $this->student->id,
            'certificate_type' => 'transfer',
        ]);
    }

    public function test_id_card_bulk_generation_redirects_to_pdf_preview(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('school-admin.id-cards.preview'), [
                'student_ids' => [$this->student->id],
            ])
            ->assertRedirect();

        $this->actingAs($this->admin)
            ->get($response->headers->get('Location'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $otherStudent = $this->studentFor(8, 'Other Student', $this->otherSchool);
        $this->actingAs($this->admin)
            ->post(route('school-admin.id-cards.preview'), [
                'student_ids' => [$this->student->id, $otherStudent->id],
            ])
            ->assertUnprocessable();
    }

    public function test_certificate_and_id_card_screens_render_real_data_and_generic_records_are_closed(): void
    {
        $template = $this->templateFor('character-cert');
        $idTemplate = $this->templateFor('student-id-card', 'id-card');
        $certificate = Certificate::forceCreate([
            'tenant_id' => $this->tenant->id,
            'school_id' => $this->school->id,
            'student_id' => $this->student->id,
            'document_template_id' => $template->id,
            'generated_by' => $this->admin->id,
            'certificate_type' => 'character',
            'certificate_number' => 'CHARACTER-'.now()->year.'-000001',
            'idempotency_key' => 'screen-cert-key-1',
            'verification_hash' => hash('sha256', 'test-verification-code'),
            'payload' => ['school_name' => 'Greenwood Academy', 'student_name' => 'Asha Verma'],
            'status' => 'issued',
            'issued_on' => now()->toDateString(),
            'generated_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->get(route('school-admin.operations.screen', ['module' => 'certificates', 'screen' => 'templates']))
            ->assertOk()
            ->assertSee($template->name)
            ->assertSee(route('school-admin.document-templates.store', [], false), false);

        $this->actingAs($this->admin)
            ->get(route('school-admin.operations.screen', ['module' => 'certificates', 'screen' => 'student-selection']))
            ->assertOk()
            ->assertSee('Asha Verma')
            ->assertSee(route('school-admin.certificates.generate', [], false), false);

        $this->actingAs($this->admin)
            ->get(route('school-admin.operations.screen', ['module' => 'certificates', 'screen' => 'preview']))
            ->assertOk()
            ->assertSee('CHARACTER-'.now()->year.'-000001')
            ->assertSee(route('school-admin.certificates.download', ['id' => $certificate->id], false), false);

        $this->actingAs($this->admin)
            ->get(route('school-admin.operations.screen', ['module' => 'certificates', 'screen' => 'generation']))
            ->assertOk()
            ->assertSee('CHARACTER-'.now()->year.'-000001');

        $this->actingAs($this->admin)
            ->get(route('school-admin.operations.screen', ['module' => 'id-cards', 'screen' => 'templates']))
            ->assertOk()
            ->assertSee($idTemplate->name);

        $this->actingAs($this->admin)
            ->get(route('school-admin.operations.screen', ['module' => 'id-cards', 'screen' => 'bulk-generation']))
            ->assertOk()
            ->assertSee('Asha Verma')
            ->assertSee(route('school-admin.id-cards.preview', [], false), false);

        $this->actingAs($this->admin)
            ->get(route('school-admin.operations.screen', ['module' => 'id-cards', 'screen' => 'printing']))
            ->assertOk()
            ->assertSee('Asha Verma');

        $this->actingAs($this->admin)
            ->post(route('school-admin.workspace.records.store', ['module' => 'certificates', 'screen' => 'templates']), [
                'name' => 'Generic placeholder',
                'status' => 'active',
            ])
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->post(route('school-admin.workspace.records.store', ['module' => 'id-cards', 'screen' => 'bulk-generation']), [
                'name' => 'Generic placeholder',
                'status' => 'active',
            ])
            ->assertNotFound();

        $this->assertDatabaseMissing('workspace_records', ['name' => 'Generic placeholder']);
    }
}

<?php

namespace Tests\Feature;

use App\Jobs\PdfGenerationJob;
use App\Models\CertificateSequence;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\School;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\TenantDomain;
use App\Models\User;
use App\Services\CertificateService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_document_download_is_limited_to_the_selected_school(): void
    {
        [$tenant, $school, $admin] = $this->createWorkspace();
        $otherTenant = Tenant::query()->create(['name' => 'Other tenant', 'slug' => 'other-'.fake()->unique()->slug()]);
        $otherSchool = School::query()->create(['tenant_id' => $otherTenant->id, 'name' => 'Other School', 'slug' => 'other-'.fake()->unique()->slug()]);
        $document = Document::withoutGlobalScopes()->create([
            'tenant_id' => $otherTenant->id,
            'school_id' => $otherSchool->id,
            'title' => 'Private record',
            'type' => 'student-record',
            'original_name' => 'record.pdf',
            'mime_type' => 'application/pdf',
            'size' => 12,
            'disk' => 'local',
            'path' => 'private/record.pdf',
            'status' => 'verified',
        ]);

        app(TenantContext::class)->set($tenant);
        $this->actingAs($admin)->getJson('/api/v1/documents/'.$document->id.'/download')->assertNotFound();
    }

    public function test_document_upload_is_private_and_creates_version_history(): void
    {
        [$tenant, $school, $admin] = $this->createWorkspace();
        app(TenantContext::class)->set($tenant);
        Storage::fake('local');
        config(['documents.antivirus_binary' => null, 'documents.require_antivirus' => false]);
        $type = DocumentType::query()->where('code', 'student-record')->firstOrFail();
        $student = $school->students()->create(['admission_number' => 'DOC-001', 'first_name' => 'Asha', 'status' => 'active']);
        $upload = UploadedFile::fake()->createWithContent('record.pdf', "%PDF-1.4\n% test");

        $response = $this->actingAs($admin)->post('/api/v1/documents', [
            'student_id' => $student->id,
            'document_type_id' => $type->id,
            'type' => 'student-record',
            'file' => $upload,
        ]);

        $response->assertCreated();
        $document = Document::query()->firstOrFail();
        $this->assertSame('pending', $document->status);
        $this->assertSame($tenant->id, $document->tenant_id);
        $this->assertDatabaseHas('document_versions', ['document_id' => $document->id, 'version' => 1]);
        Storage::disk('local')->assertExists($document->path);
        $this->assertStringStartsWith('tenants/'.$tenant->id.'/schools/'.$school->id.'/', $document->path);
    }

    public function test_certificate_generation_retries_use_one_number_and_public_verification_is_minimal(): void
    {
        [$tenant, $school, $admin] = $this->createWorkspace();
        app(TenantContext::class)->set($tenant);
        Queue::fake([PdfGenerationJob::class]);
        $student = $school->students()->create(['admission_number' => 'CERT-001', 'first_name' => 'Maya', 'last_name' => 'Rao', 'class_name' => 'Grade 6', 'status' => 'active']);
        $service = app(CertificateService::class);
        $attributes = ['certificate_type' => 'completion', 'idempotency_key' => 'completion-2026-001'];

        $first = $service->generate($school, $student, $admin, $attributes);
        $verificationCode = $first->getAttribute('verification_code');
        $retry = $service->generate($school, $student, $admin, $attributes);

        $this->assertSame($first->id, $retry->id);
        $this->assertSame($first->certificate_number, $retry->certificate_number);
        $this->assertSame(2, (int) CertificateSequence::query()->where('school_id', $school->id)->where('certificate_type', 'completion')->value('next_number'));
        Queue::assertPushed(PdfGenerationJob::class, 1);

        \Illuminate\Support\Facades\DB::table('certificates')->where('id', $first->id)->update(['status' => 'issued']);
        $response = $this->getJson('/api/v1/certificates/'.$verificationCode.'/verify')->assertOk();
        $response->assertJsonPath('data.valid', true)->assertJsonPath('data.certificate_number', $first->certificate_number);
        $response->assertJsonMissingPath('data.admission_number')->assertJsonMissingPath('data.guardian')->assertJsonMissingPath('data.payload');
    }

    private function createWorkspace(): array
    {
        $tenant = Tenant::query()->create(['name' => 'Documents workspace', 'slug' => 'documents-'.fake()->unique()->slug(), 'status' => 'active']);
        $school = School::query()->create(['tenant_id' => $tenant->id, 'name' => 'Documents School', 'slug' => 'documents-school-'.fake()->unique()->slug(), 'status' => 'active']);
        TenantDomain::query()->create(['tenant_id' => $tenant->id, 'domain' => 'documents.test', 'is_primary' => true, 'verified_at' => now()]);
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => 'school_admin']);
        TenantMembership::query()->create(['tenant_id' => $tenant->id, 'user_id' => $admin->id, 'role' => 'school_admin', 'status' => 'active']);

        $this->withServerVariables(['HTTP_HOST' => 'documents.test', 'SERVER_NAME' => 'documents.test']);

        return [$tenant, $school, $admin];
    }
}

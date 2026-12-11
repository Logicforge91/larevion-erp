<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\AcademicSection;
use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\AdmissionManagementService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdmissionWorkflowTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_an_approved_payment_arrangement_completes_admission_and_connects_the_student_to_school_operations(): void
    {
        Storage::fake('local');
        ['tenant' => $tenant, 'school' => $school, 'admin' => $admin, 'parent' => $parent, 'studentUser' => $studentUser, 'year' => $year] = $this->workspace();
        $class = AcademicClass::query()->create([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'name' => 'Class 5',
            'code' => 'C5',
            'capacity' => 30,
            'is_active' => true,
        ]);
        AcademicSection::query()->create([
            'school_id' => $school->id,
            'academic_class_id' => $class->id,
            'name' => 'A',
            'capacity' => 30,
        ]);
        app(TenantContext::class)->set($tenant);
        $admissions = app(AdmissionManagementService::class);
        $application = $admissions->createApplication($school, [
            'academic_year_id' => $year->id,
            'student_user_id' => $studentUser->id,
            'first_name' => 'Aarav',
            'last_name' => 'Perera',
            'date_of_birth' => '2017-05-12',
            'gender' => 'Male',
            'class_name' => 'Class 5',
            'form_data' => ['section' => 'A', 'admission_date' => '2027-01-05', 'blood_group' => 'O+'],
            'guardians' => [[
                'name' => $parent->name,
                'relationship' => 'Father',
                'email' => $parent->email,
                'phone' => '+94 77 123 4567',
                'is_primary' => true,
            ]],
            'documents' => [
                ['type' => 'student_photo', 'file' => UploadedFile::fake()->image('student.jpg')],
                ['type' => 'birth_certificate', 'file' => UploadedFile::fake()->create('birth-certificate.pdf', 20, 'application/pdf')],
            ],
        ], $admin);
        $application->forceFill(['admission_fee_amount' => '1000.00', 'payment_status' => 'pending'])->save();
        $admissions->submit($school, $application->id, $parent);
        foreach ($application->refresh()->applicationDocuments as $document) {
            $admissions->reviewDocument($school, $application->id, $document->id, $admin, true);
        }
        $admissions->approve($school, $application->id, $admin);
        $application = $admissions->approvePaymentArrangement($school, $application->id, $admin, 1000, '2027-02-15', 'Approved in two instalments.');

        $result = $admissions->enroll($school, $application->id, $admin);

        $student = $result['student'];
        $this->assertInstanceOf(Student::class, $student);
        $this->assertSame('enrolled', $result['application']->status);
        $this->assertSame('arranged', $result['application']->payment_status);
        $this->assertSame('approved', $result['application']->payment_arrangement_status);
        $this->assertSame('A', $student->section);
        $this->assertSame('2027-01-05', $student->admission_date->toDateString());
        $this->assertTrue($student->enrollments()->where('status', 'active')->where('class_name', 'Class 5')->where('section', 'A')->exists());

        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'class_name' => 'Class 5',
            'section' => 'A',
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('student_guardians', [
            'student_id' => $student->id,
            'authorized_for_portal' => true,
            'receives_financial_notices' => true,
        ]);
        $this->assertDatabaseHas('student_documents', ['student_id' => $student->id, 'type' => 'birth_certificate']);
        $this->assertDatabaseHas('admission_status_histories', ['admission_application_id' => $application->id, 'to_status' => 'enrolled']);
        $this->assertTrue($parent->refresh()->is_active);
        $this->assertTrue($studentUser->refresh()->is_active);
        $this->assertSame($studentUser->id, $student->user_id);
        $this->assertSame($student->id, AdmissionApplication::query()->findOrFail($application->id)->student_id);
        $this->assertSame($school->id, Student::query()->whereKey($student->id)->firstOrFail()->school_id);
        $this->assertTrue(StudentDocument::query()->where('student_id', $student->id)->exists());
    }

    public function test_enrollment_rejects_an_insufficient_payment_arrangement_without_changing_the_application(): void
    {
        ['tenant' => $tenant, 'school' => $school, 'admin' => $admin, 'year' => $year] = $this->workspace();
        $class = AcademicClass::query()->create([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'name' => 'Class 5',
            'code' => 'C5',
            'capacity' => 30,
            'is_active' => true,
        ]);
        AcademicSection::query()->create(['school_id' => $school->id, 'academic_class_id' => $class->id, 'name' => 'A', 'capacity' => 30]);
        app(TenantContext::class)->set($tenant);
        $application = AdmissionApplication::query()->create([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'application_number' => 'ADM-'.Str::upper(Str::random(8)),
            'first_name' => 'Maya',
            'last_name' => 'Perera',
            'class_name' => 'Class 5',
            'status' => 'approved',
            'payment_status' => 'pending',
            'admission_fee_amount' => 1000,
            'admission_fee_paid' => 0,
            'admission_fee_refunded' => 0,
            'payment_arrangement_status' => 'approved',
            'payment_arrangement_amount' => 500,
            'payment_arrangement_due_date' => '2027-02-15',
            'form_data' => ['section' => 'A'],
        ]);

        $this->expectExceptionMessage('paid or covered by an approved payment arrangement');
        app(AdmissionManagementService::class)->enroll($school, $application->id, $admin);
    }

    /**
     * @return array{tenant: Tenant, school: School, admin: User, parent: User, studentUser: User, year: AcademicYear}
     */
    private function workspace(): array
    {
        $tenant = Tenant::query()->create([
            'name' => 'Admission workflow tenant',
            'slug' => 'admission-workflow-'.Str::lower(Str::random(10)),
            'status' => 'active',
        ]);
        $school = School::factory()->create(['tenant_id' => $tenant->id]);
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => 'school_admin']);
        $parent = User::factory()->create(['school_id' => $school->id, 'role' => 'parent', 'is_active' => false]);
        $studentUser = User::factory()->create(['school_id' => $school->id, 'role' => 'student', 'is_active' => false]);
        foreach ([$admin, $parent, $studentUser] as $user) {
            TenantMembership::query()->create(['tenant_id' => $tenant->id, 'user_id' => $user->id, 'role' => $user->role, 'status' => 'active']);
        }
        $year = AcademicYear::query()->create([
            'school_id' => $school->id,
            'name' => '2027-2028',
            'starts_on' => '2027-01-01',
            'ends_on' => '2027-12-31',
            'is_current' => true,
            'status' => 'open',
        ]);

        return compact('tenant', 'school', 'admin', 'parent', 'studentUser', 'year');
    }
}

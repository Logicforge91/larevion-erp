<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\Guardian;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentTransfer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class StudentTransferService
{
    public function __construct(
        private readonly StudentEnrollmentService $enrollments,
        private readonly TenantService $tenantFiles,
    ) {}

    public function request(School $school, Student $student, array $data, User $actor): StudentTransfer
    {
        return DB::transaction(function () use ($school, $student, $data, $actor): StudentTransfer {
            $student = $school->students()->lockForUpdate()->findOrFail($student->id);
            abort_unless($student->status === 'active', 409, 'Only active students can be transferred.');
            abort_unless(! $student->transfers()->where('status', 'pending')->exists(), 409, 'This student already has a pending transfer request.');
            $toSchool = isset($data['to_school_id']) ? School::query()->where('tenant_id', $school->tenant_id)->findOrFail($data['to_school_id']) : $school;
            $toBranch = isset($data['to_branch_id']) ? $toSchool->branches()->findOrFail($data['to_branch_id']) : null;
            $targetYear = isset($data['to_academic_year_id']) ? $toSchool->academicYears()->findOrFail($data['to_academic_year_id']) : null;
            if ($toSchool->id !== $school->id) {
                $targetYear ??= $toSchool->academicYears()->where('is_current', true)->first();
                abort_unless($targetYear, 422, 'Choose an academic year for the destination school.');
            }
            $targetClassName = $data['to_class_name'] ?? $student->class_name;
            abort_unless($toSchool->academicClasses()->where('name', $targetClassName)->where('academic_year_id', $targetYear?->id ?? $student->academic_year_id)->exists(), 422, 'The target class is not available at the destination school.');
            abort_unless($toSchool->id !== $school->id || ($toBranch && $toBranch->id !== $student->branch_id), 422, 'Select a different school or branch for transfer.');

            return $student->transfers()->create([
                'school_id' => $school->id,
                'from_branch_id' => $student->branch_id,
                'to_branch_id' => $toBranch?->id,
                'from_school_id' => $school->id,
                'to_school_id' => $toSchool->id,
                'to_academic_year_id' => $targetYear?->id ?? $student->academic_year_id,
                'to_class_name' => $targetClassName,
                'to_section' => $data['to_section'] ?? $student->section,
                'requested_by' => $actor->id,
                'status' => 'pending',
                'reason' => $data['reason'],
            ]);
        });
    }

    public function approve(School $sourceSchool, StudentTransfer $transfer, User $actor): Student
    {
        $copiedPaths = [];
        try {
            return DB::transaction(function () use ($sourceSchool, $transfer, $actor, &$copiedPaths): Student {
                $transfer = $sourceSchool->students()->findOrFail($transfer->student_id)->transfers()->lockForUpdate()->findOrFail($transfer->id);
                abort_unless($transfer->status === 'pending', 409, 'This transfer is already resolved.');
                $student = $sourceSchool->students()->lockForUpdate()->with(['guardians.guardian', 'profile', 'addresses', 'documents'])->findOrFail($transfer->student_id);
                $targetSchool = School::query()->where('tenant_id', $sourceSchool->tenant_id)->findOrFail($transfer->to_school_id);
                $targetClassName = $transfer->to_class_name ?? $student->class_name;
                $targetYearId = $transfer->to_academic_year_id ?? $student->academic_year_id;
                $targetNumber = $student->admission_number;
                if ($targetSchool->students()->where('admission_number', $targetNumber)->exists()) {
                    $targetNumber = 'TR-'.$student->id.'-'.strtoupper(str()->random(8));
                }
                $newStudent = $targetSchool->students()->create($student->only([
                    'branch_id', 'first_name', 'last_name', 'date_of_birth', 'gender', 'blood_group', 'admission_date', 'guardian_name', 'guardian_phone', 'guardian_email', 'metadata',
                ]) + ['admission_number' => $targetNumber, 'branch_id' => $transfer->to_branch_id, 'academic_year_id' => $targetYearId, 'class_name' => $targetClassName, 'section' => $transfer->to_section ?? $student->section, 'status' => 'active']);
                if ($transfer->to_branch_id) {
                    $newStudent->update(['branch_id' => $transfer->to_branch_id]);
                }
                $student->update(['status' => 'transferred']);
                $student->enrollments()->where('status', 'active')->update(['status' => 'transferred', 'ends_on' => today()]);
                $this->enrollments->start($targetSchool, $newStudent, $actor, today()->toDateString());
                $student->statusHistory()->create(['school_id' => $sourceSchool->id, 'changed_by' => $actor->id, 'from_status' => 'active', 'to_status' => 'transferred', 'reason' => $transfer->reason]);
                $newStudent->statusHistory()->create(['school_id' => $targetSchool->id, 'changed_by' => $actor->id, 'to_status' => 'active', 'reason' => 'Transferred from school '.$sourceSchool->name.'.']);
                foreach ($student->guardians as $link) {
                    $sourceGuardian = $link->guardian;
                    $guardianData = ['school_id' => $targetSchool->id, 'name' => $sourceGuardian->name, 'email' => $sourceGuardian->email, 'phone' => $sourceGuardian->phone, 'national_id' => $sourceGuardian->national_id];
                    $guardianUserId = $sourceSchool->id === $targetSchool->id ? $sourceGuardian->user_id : null;
                    $targetGuardian = $guardianUserId
                        ? Guardian::query()->firstOrCreate(['school_id' => $targetSchool->id, 'user_id' => $guardianUserId], $guardianData)
                        : Guardian::query()->create($guardianData);
                    $newStudent->guardians()->create($link->only(['relationship', 'is_primary', 'authorized_for_portal', 'receives_academic_notices', 'receives_financial_notices']) + ['school_id' => $targetSchool->id, 'guardian_id' => $targetGuardian->id]);
                }
                if ($profile = $student->profile) {
                    $newStudent->profile()->create($profile->only(['national_id', 'preferred_name', 'religion', 'nationality', 'metadata']) + ['school_id' => $targetSchool->id]);
                }
                foreach ($student->addresses as $address) {
                    $newStudent->addresses()->create($address->only(['type', 'line_1', 'line_2', 'city', 'region', 'postal_code', 'country', 'is_primary']) + ['school_id' => $targetSchool->id]);
                }
                foreach ($student->documents as $document) {
                    $targetPath = $this->tenantFiles->storagePathForSchool($targetSchool, 'students/'.$newStudent->id.'/documents/'.Str::uuid().'.'.($this->extension($document->original_name) ?: 'bin'));
                    $disk = Storage::disk($document->disk);
                    abort_unless($disk->exists($document->path), 422, 'A source student document is unavailable and could not be transferred.');
                    abort_unless($disk->copy($document->path, $targetPath), 500, 'A student document could not be copied to the destination school.');
                    $copiedPaths[] = ['disk' => $document->disk, 'path' => $targetPath];
                    $newStudent->documents()->create($document->only(['type', 'original_name', 'mime_type', 'size', 'expires_on']) + ['school_id' => $targetSchool->id, 'uploaded_by' => $actor->id, 'disk' => $document->disk, 'path' => $targetPath]);
                }
                $transfer->update(['target_student_id' => $newStudent->id, 'status' => 'approved', 'approved_by' => $actor->id, 'transferred_at' => now()]);

                return $newStudent;
            });
        } catch (Throwable $exception) {
            foreach ($copiedPaths as $copiedPath) {
                Storage::disk($copiedPath['disk'])->delete($copiedPath['path']);
            }

            throw $exception;
        }
    }

    public function generateTransferCertificate(School $sourceSchool, StudentTransfer $transfer, User $actor, CertificateService $certificates, ?int $templateId = null): Certificate
    {
        $transfer = $sourceSchool->students()->findOrFail($transfer->student_id)->transfers()->findOrFail($transfer->id);
        abort_unless($transfer->status === 'approved', 409, 'A transfer certificate can only be issued after the transfer is approved.');
        $student = $sourceSchool->students()->findOrFail($transfer->student_id);

        return $certificates->generate($sourceSchool, $student, $actor, [
            'template_id' => $templateId,
            'certificate_type' => 'transfer_certificate',
            'idempotency_key' => 'transfer-'.$transfer->id,
            'metadata' => [
                'transfer_id' => $transfer->id,
                'reason' => $transfer->reason,
                'transferred_at' => $transfer->transferred_at?->toDateString(),
            ],
        ]);
    }

    private function extension(string $name): ?string
    {
        $extension = Str::lower((string) pathinfo($name, PATHINFO_EXTENSION));

        return in_array($extension, ['pdf', 'jpg', 'jpeg', 'png', 'webp'], true) ? $extension : null;
    }
}

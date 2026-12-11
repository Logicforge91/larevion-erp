<?php

namespace App\Services;

use App\Events\AdmissionCancelled;
use App\Events\ApplicationApproved;
use App\Events\ApplicationSubmitted;
use App\Events\StudentAdmitted;
use App\Models\AcademicClass;
use App\Models\AdmissionApplication;
use App\Models\AdmissionAssessment;
use App\Models\AdmissionWaitingList;
use App\Models\ApplicationDocument;
use App\Models\School;
use App\Models\SchoolSetting;
use App\Models\User;
use App\Support\AdmissionFormConfiguration;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class AdmissionManagementService
{
    public function __construct(
        private readonly AdmissionFormConfiguration $formConfiguration,
        private readonly TenantService $tenantService,
        private readonly StudentEnrollmentService $enrollments,
        private readonly GuardianService $guardians,
    ) {}

    public function createApplication(School $school, array $attributes, User $actor): AdmissionApplication
    {
        $storedPaths = [];
        try {
            return DB::transaction(function () use ($school, $attributes, $actor, &$storedPaths): AdmissionApplication {
                $guardians = $attributes['guardians'] ?? [];
                $documents = $attributes['documents'] ?? [];
                unset($attributes['guardians'], $attributes['documents']);
                $feeAmount = $this->configuredFee($school);
                $application = $school->admissionApplications()->create($attributes + [
                    'application_number' => $this->nextNumber($school, 'application'),
                    'status' => 'draft',
                    'payment_status' => $feeAmount > 0 ? 'pending' : 'paid',
                    'admission_fee_amount' => $this->money($feeAmount),
                    'required_document_types' => $this->requiredDocuments($school),
                ]);
                $this->transition($application, 'draft', $actor, 'Application created.');
                $this->saveGuardians($application, $guardians);
                $this->storeDocuments($application, $documents, $storedPaths);

                return $application->load(['guardians', 'applicationDocuments', 'statusHistory']);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);
            throw $exception;
        }
    }

    public function updateApplication(School $school, int $applicationId, array $attributes, User $actor): AdmissionApplication
    {
        $storedPaths = [];
        try {
            return DB::transaction(function () use ($school, $applicationId, $attributes, &$storedPaths): AdmissionApplication {
                $application = $school->admissionApplications()->lockForUpdate()->findOrFail($applicationId);
                abort_unless($application->status === 'draft', 409, 'Only draft applications can be edited.');
                $guardians = $attributes['guardians'] ?? null;
                $documents = $attributes['documents'] ?? [];
                unset($attributes['guardians'], $attributes['documents']);
                $application->update($attributes);
                if ($guardians !== null) {
                    $this->saveGuardians($application, $guardians);
                }
                $this->storeDocuments($application, $documents, $storedPaths);

                return $application->refresh()->load(['guardians', 'applicationDocuments', 'statusHistory']);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);
            throw $exception;
        }
    }

    public function submit(School $school, int $applicationId, User $actor): AdmissionApplication
    {
        $application = DB::transaction(function () use ($school, $applicationId, $actor): AdmissionApplication {
            $application = $school->admissionApplications()->lockForUpdate()->findOrFail($applicationId);
            abort_unless($application->status === 'draft', 409, 'Only draft applications can be submitted.');
            $requiredDocuments = $application->required_document_types ?? [];
            foreach ($requiredDocuments as $documentType) {
                abort_unless($application->applicationDocuments()->where('document_type', $documentType)->exists(), 422, "The required {$documentType} document is missing.");
            }
            $this->transition($application, 'submitted', $actor, 'Application submitted.');
            $application->forceFill(['submitted_at' => now()])->save();

            return $application->refresh()->load(['guardians', 'applicationDocuments', 'statusHistory']);
        });
        event(new ApplicationSubmitted($application));

        return $application;
    }

    public function uploadDocuments(School $school, int $applicationId, array $documents): AdmissionApplication
    {
        $storedPaths = [];
        try {
            return DB::transaction(function () use ($school, $applicationId, $documents, &$storedPaths): AdmissionApplication {
                $application = $school->admissionApplications()->lockForUpdate()->findOrFail($applicationId);
                abort_unless(in_array($application->status, ['draft', 'submitted', 'under_review'], true), 409, 'Documents cannot be changed in this application state.');
                $this->storeDocuments($application, $documents, $storedPaths);

                return $application->refresh()->load('applicationDocuments');
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);
            throw $exception;
        }
    }

    public function approve(School $school, int $applicationId, User $reviewer, ?string $reason = null): AdmissionApplication
    {
        [$application, $approved] = DB::transaction(function () use ($school, $applicationId, $reviewer, $reason): array {
            $application = $school->admissionApplications()->lockForUpdate()->findOrFail($applicationId);
            abort_unless(in_array($application->status, ['submitted', 'under_review'], true), 409, 'Only submitted applications can be approved.');
            $this->assertRequiredDocumentsVerified($school, $application);
            $class = $this->lockClassForApplication($school, $application);
            $this->enrollments->assertSectionAvailable($class, data_get($application->form_data, 'section'));
            $isFull = $this->classIsFull($school, $class, data_get($application->form_data, 'section'));
            $decision = $isFull ? 'waitlisted' : 'approved';
            $this->transition($application, $decision, $reviewer, $reason);
            $application->approvals()->create(['school_id' => $school->id, 'reviewed_by' => $reviewer->id, 'decision' => $decision, 'reason' => $reason, 'decided_at' => now()]);
            if ($isFull) {
                $this->createWaitingListEntry($school, $application);
            }

            return [$application->refresh()->load(['guardians', 'applicationDocuments', 'approvals', 'waitingListEntry', 'statusHistory']), ! $isFull];
        });
        if ($approved) {
            event(new ApplicationApproved($application));
        }

        return $application;
    }

    public function reject(School $school, int $applicationId, User $reviewer, string $reason): AdmissionApplication
    {
        return DB::transaction(function () use ($school, $applicationId, $reviewer, $reason): AdmissionApplication {
            $application = $school->admissionApplications()->lockForUpdate()->findOrFail($applicationId);
            abort_unless(in_array($application->status, ['submitted', 'under_review', 'waitlisted'], true), 409, 'This application cannot be rejected in its current state.');
            $this->transition($application, 'rejected', $reviewer, $reason);
            $application->approvals()->create(['school_id' => $school->id, 'reviewed_by' => $reviewer->id, 'decision' => 'rejected', 'reason' => $reason, 'decided_at' => now()]);
            $application->waitingListEntry()->where('status', 'waiting')->update(['status' => 'withdrawn', 'resolved_at' => now()]);

            return $application->refresh()->load(['approvals', 'statusHistory']);
        });
    }

    public function enroll(School $school, int $applicationId, User $actor): array
    {
        [$application, $student] = DB::transaction(function () use ($school, $applicationId, $actor): array {
            $application = $school->admissionApplications()->lockForUpdate()->findOrFail($applicationId);
            abort_unless($application->status === 'approved', 409, 'Only approved applications can be enrolled.');
            abort_unless($application->student_id === null, 409, 'This application has already been converted into a student.');
            $feeSettled = $this->moneyCents($application->admission_fee_paid) - $this->moneyCents($application->admission_fee_refunded) >= $this->moneyCents($application->admission_fee_amount);
            $arrangementApproved = $application->payment_arrangement_status === 'approved'
                && $this->moneyCents($application->payment_arrangement_amount) >= $this->outstandingFeeCents($application);
            abort_unless($feeSettled || $arrangementApproved, 409, 'The admission fee must be paid or covered by an approved payment arrangement before enrollment.');
            $class = $this->lockClassForApplication($school, $application);
            $this->enrollments->assertSectionAvailable($class, data_get($application->form_data, 'section'));
            if ($this->classIsFull($school, $class, data_get($application->form_data, 'section'))) {
                $this->transition($application, 'waitlisted', $actor, 'Class capacity filled before enrollment.');
                $this->createWaitingListEntry($school, $application);

                return [$application->refresh(), null];
            }

            $primaryGuardian = $application->guardians()->where('is_primary', true)->first();
            $studentUser = $application->student_user_id
                ? $school->users()->whereKey($application->student_user_id)->where('role', 'student')->first()
                : null;
            abort_unless(! $application->student_user_id || $studentUser, 422, 'The student account is not assigned to this school.');
            $guardianUser = $application->guardian_user_id
                ? $school->users()->whereKey($application->guardian_user_id)->where('role', 'parent')->first()
                : null;
            if (! $guardianUser && filled($primaryGuardian?->email)) {
                $guardianUser = $school->users()->where('role', 'parent')->where('email', $primaryGuardian->email)->first();
            }
            abort_unless(! $application->guardian_user_id || $guardianUser, 422, 'The parent account is not assigned to this school.');
            if ($guardianUser) {
                $guardianUser->forceFill(['is_active' => true])->save();
                $application->forceFill(['guardian_user_id' => $guardianUser->id])->save();
            }
            if ($studentUser) {
                $studentUser->forceFill(['is_active' => true])->save();
            }
            $student = $school->students()->create([
                'branch_id' => $application->branch_id,
                'academic_year_id' => $application->academic_year_id,
                'admission_number' => $this->nextNumber($school, 'student'),
                'first_name' => $application->first_name,
                'last_name' => $application->last_name,
                'date_of_birth' => $application->date_of_birth,
                'gender' => $application->gender,
                'admission_date' => data_get($application->form_data, 'admission_date', now()->toDateString()),
                'class_name' => $application->class_name,
                'section' => data_get($application->form_data, 'section'),
                'status' => 'active',
                'user_id' => $studentUser?->id,
                'blood_group' => data_get($application->form_data, 'blood_group'),
                'guardian_name' => $primaryGuardian?->name ?? $application->guardian_name,
                'guardian_phone' => $primaryGuardian?->phone ?? $application->guardian_phone,
                'guardian_email' => $primaryGuardian?->email ?? $application->guardian_email,
                'metadata' => ['admission_application_id' => $application->id, 'application_number' => $application->application_number],
            ]);
            $this->enrollments->start($school, $student, $actor);
            $student->statusHistory()->create(['school_id' => $school->id, 'changed_by' => $actor->id, 'to_status' => 'active', 'reason' => 'Admitted from application '.$application->application_number.'.']);
            foreach ($application->guardians()->get() as $applicationGuardian) {
                $guardianData = [
                    'name' => $applicationGuardian->name,
                    'email' => $applicationGuardian->email,
                    'phone' => $applicationGuardian->phone,
                    'relationship' => $applicationGuardian->relationship,
                    'is_primary' => $applicationGuardian->is_primary,
                    'authorized_for_portal' => false,
                ];
                if ($guardianUser && $applicationGuardian->is_primary) {
                    $guardianData['user_id'] = $guardianUser->id;
                    $guardianData['authorized_for_portal'] = true;
                    $guardianData['receives_academic_notices'] = true;
                    $guardianData['receives_financial_notices'] = true;
                }
                $this->guardians->attach($school, $student, $guardianData);
            }
            foreach ($application->applicationDocuments()->where('status', 'verified')->get() as $applicationDocument) {
                $student->documents()->create([
                    'school_id' => $school->id,
                    'uploaded_by' => $applicationDocument->reviewed_by ?? $actor->id,
                    'type' => $applicationDocument->document_type,
                    'disk' => $applicationDocument->disk,
                    'path' => $applicationDocument->path,
                    'original_name' => $applicationDocument->original_name,
                    'mime_type' => $applicationDocument->mime_type,
                    'size' => $applicationDocument->size,
                ]);
            }
            $this->transition($application, 'enrolled', $actor, 'Application enrolled.');
            $application->forceFill(['student_id' => $student->id])->save();
            $application->waitingListEntry()->whereIn('status', ['waiting', 'offered'])->update(['status' => 'enrolled', 'resolved_at' => now()]);

            return [$application->refresh()->load(['guardians', 'student', 'statusHistory']), $student];
        });
        if ($student) {
            event(new StudentAdmitted($application, $student));
        }

        return ['application' => $application, 'student' => $student, 'waitlisted' => $student === null];
    }

    public function addToWaitingList(School $school, int $applicationId, User $actor): AdmissionApplication
    {
        return DB::transaction(function () use ($school, $applicationId, $actor): AdmissionApplication {
            $application = $school->admissionApplications()->lockForUpdate()->findOrFail($applicationId);
            abort_unless(in_array($application->status, ['submitted', 'under_review'], true), 409, 'Only submitted applications can be waitlisted.');
            abort_unless(! $application->waitingListEntry()->exists(), 409, 'This application already has a waiting-list entry.');
            $this->lockClassForApplication($school, $application);
            $this->transition($application, 'waitlisted', $actor, 'Application added to the waiting list.');
            $this->createWaitingListEntry($school, $application);

            return $application->refresh()->load('waitingListEntry');
        });
    }

    public function offerWaitingListEntry(School $school, int $entryId, User $actor): AdmissionApplication
    {
        [$application, $approved] = DB::transaction(function () use ($school, $entryId, $actor): array {
            $entry = $school->admissionWaitingLists()->lockForUpdate()->findOrFail($entryId);
            abort_unless($entry->status === 'waiting', 409, 'This waiting-list entry is already resolved.');
            $application = $school->admissionApplications()->lockForUpdate()->findOrFail($entry->admission_application_id);
            $class = $this->lockClassForApplication($school, $application);
            $this->assertRequiredDocumentsVerified($school, $application);
            $this->enrollments->assertSectionAvailable($class, data_get($application->form_data, 'section'));
            abort_unless(! $this->classIsFull($school, $class, data_get($application->form_data, 'section')), 409, 'The class has no open capacity.');
            $this->transition($application, 'approved', $actor, 'A place was offered from the waiting list.');
            $application->approvals()->create(['school_id' => $school->id, 'reviewed_by' => $actor->id, 'decision' => 'approved', 'reason' => 'Offered from waiting list.', 'decided_at' => now()]);
            $entry->update(['status' => 'offered', 'resolved_at' => now()]);

            return [$application->refresh()->load(['approvals', 'waitingListEntry', 'statusHistory']), true];
        });
        if ($approved) {
            event(new ApplicationApproved($application));
        }

        return $application;
    }

    public function collectFee(School $school, int $applicationId, User $collector, float $amount, string $method, ?string $reference = null): AdmissionApplication
    {
        return DB::transaction(function () use ($school, $applicationId, $collector, $amount, $method, $reference): AdmissionApplication {
            $application = $school->admissionApplications()->lockForUpdate()->findOrFail($applicationId);
            abort_unless(! in_array($application->status, ['cancelled', 'rejected'], true), 409, 'Fees cannot be collected for this application.');
            $amountCents = $this->moneyCents($amount);
            $remaining = $this->moneyCents($application->admission_fee_amount) - $this->moneyCents($application->admission_fee_paid) + $this->moneyCents($application->admission_fee_refunded);
            abort_unless($amountCents > 0 && $amountCents <= $remaining, 422, 'Payment must be greater than zero and no greater than the amount due.');
            $newPaid = $this->moneyCents($application->admission_fee_paid) + $amountCents;
            $application->feeTransactions()->create([
                'school_id' => $school->id,
                'processed_by' => $collector->id,
                'receipt_number' => $this->receiptNumber('APC'),
                'type' => 'charge',
                'amount' => $this->money($amountCents / 100),
                'payment_method' => $method,
                'reference' => $reference,
                'processed_at' => now(),
            ]);
            $application->update(['admission_fee_paid' => $this->money($newPaid / 100), 'payment_status' => $newPaid >= $this->moneyCents($application->admission_fee_amount) ? 'paid' : 'partial']);

            return $application->refresh()->load('feeTransactions');
        });
    }

    public function approvePaymentArrangement(School $school, int $applicationId, User $approver, float $amount, string $dueDate, ?string $notes = null): AdmissionApplication
    {
        return DB::transaction(function () use ($school, $applicationId, $approver, $amount, $dueDate, $notes): AdmissionApplication {
            $application = $school->admissionApplications()->lockForUpdate()->findOrFail($applicationId);
            abort_unless($application->status === 'approved', 409, 'A payment arrangement can only be approved for an approved application.');
            $amountCents = $this->moneyCents($amount);
            $outstandingCents = $this->outstandingFeeCents($application);
            abort_unless($outstandingCents > 0, 422, 'This application has no outstanding admission fee.');
            abort_unless($amountCents >= $outstandingCents, 422, 'The approved arrangement must cover the outstanding admission fee.');

            $application->forceFill([
                'payment_status' => 'arranged',
                'payment_arrangement_status' => 'approved',
                'payment_arrangement_amount' => $this->money($amount),
                'payment_arrangement_due_date' => $dueDate,
                'payment_arrangement_notes' => $notes,
                'payment_arrangement_approved_by' => $approver->id,
                'payment_arrangement_approved_at' => now(),
            ])->save();

            return $application->refresh()->load('feeTransactions');
        });
    }

    public function reviewDocument(School $school, int $applicationId, int $documentId, User $reviewer, bool $verified, ?string $note = null): ApplicationDocument
    {
        return DB::transaction(function () use ($school, $applicationId, $documentId, $reviewer, $verified, $note): ApplicationDocument {
            $application = $school->admissionApplications()->lockForUpdate()->findOrFail($applicationId);
            $document = $application->applicationDocuments()->lockForUpdate()->findOrFail($documentId);
            abort_unless(in_array($application->status, ['submitted', 'under_review', 'waitlisted'], true), 409, 'Documents can only be reviewed after submission.');
            $document->forceFill([
                'status' => $verified ? 'verified' : 'rejected',
                'reviewed_by' => $reviewer->id,
                'review_note' => $note,
                'reviewed_at' => now(),
            ])->save();

            return $document->refresh();
        });
    }

    public function createAssessment(School $school, int $applicationId, User $actor, array $attributes): AdmissionAssessment
    {
        return DB::transaction(function () use ($school, $applicationId, $actor, $attributes): AdmissionAssessment {
            $application = $school->admissionApplications()->lockForUpdate()->findOrFail($applicationId);
            abort_unless(! in_array($application->status, ['cancelled', 'rejected', 'enrolled'], true), 409, 'This application cannot be assessed.');

            return $application->assessments()->create($attributes + ['school_id' => $school->id, 'assessed_by' => $actor->id]);
        });
    }

    public function updateAssessment(School $school, int $assessmentId, array $attributes): AdmissionAssessment
    {
        return DB::transaction(function () use ($school, $assessmentId, $attributes): AdmissionAssessment {
            $assessment = $school->admissionAssessments()->lockForUpdate()->findOrFail($assessmentId);
            abort_unless(! in_array($assessment->application->status, ['cancelled', 'rejected', 'enrolled'], true), 409, 'This application cannot be assessed.');
            $assessment->update($attributes);

            return $assessment->refresh();
        });
    }

    public function cancel(School $school, int $applicationId, User $actor, string $reason): AdmissionApplication
    {
        $application = DB::transaction(function () use ($school, $applicationId, $actor, $reason): AdmissionApplication {
            $application = $school->admissionApplications()->lockForUpdate()->findOrFail($applicationId);
            abort_unless(! in_array($application->status, ['cancelled', 'rejected'], true), 409, 'This application has already been closed.');
            abort_unless(! $application->student_id, 409, 'Enrolled students must be withdrawn through student management before cancelling an admission.');
            $refundableCents = max(0, $this->moneyCents($application->admission_fee_paid) - $this->moneyCents($application->admission_fee_refunded));
            if ($refundableCents > 0) {
                $application->feeTransactions()->create([
                    'school_id' => $school->id,
                    'processed_by' => $actor->id,
                    'receipt_number' => $this->receiptNumber('APR'),
                    'type' => 'refund',
                    'amount' => $this->money($refundableCents / 100),
                    'note' => $reason,
                    'processed_at' => now(),
                ]);
                $application->update([
                    'admission_fee_refunded' => $this->money(($this->moneyCents($application->admission_fee_refunded) + $refundableCents) / 100),
                    'payment_status' => 'refunded',
                ]);
            }
            $application->waitingListEntry()->whereIn('status', ['waiting', 'offered'])->update(['status' => 'withdrawn', 'resolved_at' => now()]);
            $this->transition($application, 'cancelled', $actor, $reason);
            $application->forceFill(['cancelled_at' => now()])->save();

            return $application->refresh()->load(['feeTransactions', 'student', 'statusHistory']);
        });
        event(new AdmissionCancelled($application));

        return $application;
    }

    public function saveFormConfiguration(School $school, array $sections, float $feeAmount): void
    {
        DB::transaction(function () use ($school, $sections, $feeAmount): void {
            $this->formConfiguration->save($school, $sections);
            SchoolSetting::query()->updateOrCreate(
                ['school_id' => $school->getKey(), 'key' => 'admissions.fee_amount'],
                ['value' => $this->money($feeAmount), 'is_sensitive' => false],
            );
        });
    }

    private function configuredFee(School $school): float
    {
        return $this->formConfiguration->feeAmount($school);
    }

    private function saveGuardians(AdmissionApplication $application, array $guardians): void
    {
        if ($guardians === []) {
            $application->guardians()->create([
                'school_id' => $application->school_id,
                'name' => $application->guardian_name ?? 'Guardian',
                'phone' => $application->guardian_phone,
                'email' => $application->guardian_email,
                'relationship' => data_get($application->form_data, 'relationship'),
                'address' => data_get($application->form_data, 'address'),
                'is_primary' => true,
            ]);

            return;
        }

        $application->guardians()->delete();
        $primaryIndex = collect($guardians)->search(fn (array $guardian): bool => (bool) ($guardian['is_primary'] ?? false));
        foreach ($guardians as $index => $guardian) {
            unset($guardian['is_primary']);
            $application->guardians()->create($guardian + [
                'school_id' => $application->school_id,
                'is_primary' => $primaryIndex === false ? $index === 0 : $index === $primaryIndex,
            ]);
        }
        $primary = $application->guardians()->where('is_primary', true)->first();
        if ($primary) {
            $application->update(['guardian_name' => $primary->name, 'guardian_phone' => $primary->phone, 'guardian_email' => $primary->email]);
        }
    }

    private function storeDocuments(AdmissionApplication $application, array $documents, array &$storedPaths): void
    {
        $storagePath = $this->tenantService->storagePathForSchool(
            $application->school()->firstOrFail(),
            'admissions/'.$application->getKey(),
        );
        foreach ($documents as $document) {
            $file = $document['file'] ?? null;
            if (! $file instanceof UploadedFile) {
                continue;
            }
            $path = $file->store($storagePath, 'local');
            $storedPaths[] = $path;
            $application->applicationDocuments()->create([
                'school_id' => $application->school_id,
                'document_type' => $document['type'],
                'disk' => 'local',
                'path' => $path,
                'original_name' => mb_substr(basename(str_replace('\\', '/', $file->getClientOriginalName())), 0, 255),
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'size' => $file->getSize(),
                'status' => 'pending',
            ]);
        }
    }

    private function requiredDocuments(School $school): array
    {
        return collect($this->formConfiguration->sections($school))
            ->flatMap(fn (array $section): array => $section['fields'])
            ->filter(fn (array $field): bool => ($field['type'] ?? null) === 'file' && ($field['visible'] ?? false) && ($field['required'] ?? false))
            ->map(fn (array $field): string => $field['name'])
            ->values()
            ->all();
    }

    private function assertRequiredDocumentsVerified(School $school, AdmissionApplication $application): void
    {
        foreach ($application->required_document_types ?? [] as $documentType) {
            abort_unless($application->applicationDocuments()->where('document_type', $documentType)->where('status', 'verified')->exists(), 422, "The required {$documentType} document has not been verified.");
        }
    }

    private function lockClassForApplication(School $school, AdmissionApplication $application): AcademicClass
    {
        $classQuery = $school->academicClasses()->where('name', $application->class_name);
        if ($application->academic_year_id) {
            $classQuery->where('academic_year_id', $application->academic_year_id);
        } else {
            $classQuery->whereNull('academic_year_id');
        }
        $class = $classQuery->lockForUpdate()->first();
        abort_unless($class && $class->is_active, 422, 'The selected class is not available for admission.');

        return $class;
    }

    private function classIsFull(School $school, AcademicClass $class, ?string $section = null): bool
    {
        return $this->enrollments->isFull($school, $class, $section);
    }

    private function createWaitingListEntry(School $school, AdmissionApplication $application): AdmissionWaitingList
    {
        $existing = $application->waitingListEntry;
        if ($existing) {
            $existing->update(['status' => 'waiting', 'resolved_at' => null]);

            return $existing->refresh();
        }
        $position = (int) $school->admissionWaitingLists()
            ->where('class_name', $application->class_name)
            ->where('academic_year_id', $application->academic_year_id)
            ->where('status', 'waiting')
            ->max('position') + 1;

        return $application->waitingListEntry()->create([
            'school_id' => $school->id,
            'branch_id' => $application->branch_id,
            'academic_year_id' => $application->academic_year_id,
            'class_name' => $application->class_name,
            'position' => $position,
            'status' => 'waiting',
            'entered_at' => now(),
        ]);
    }

    private function transition(AdmissionApplication $application, string $toStatus, User $actor, ?string $note = null): void
    {
        $fromStatus = $application->status;
        $application->update(['status' => $toStatus]);
        $application->statusHistory()->create([
            'school_id' => $application->school_id,
            'changed_by' => $actor->id,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'note' => $note,
        ]);
    }

    private function nextNumber(School $school, string $kind): string
    {
        $year = (int) now()->format('Y');
        $column = $kind === 'student' ? 'last_student_number' : 'last_application_number';
        DB::table('admission_number_sequences')->upsert([[
            'school_id' => $school->id,
            'year' => $year,
            'last_application_number' => $kind === 'application' ? 1 : 0,
            'last_student_number' => $kind === 'student' ? 1 : 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]], ['school_id', 'year'], [$column => DB::raw($column.' + 1'), 'updated_at' => now()]);
        $number = DB::table('admission_number_sequences')->where('school_id', $school->id)->where('year', $year)->lockForUpdate()->value($column);
        $prefix = $kind === 'student' ? 'STU' : 'ADM';

        return $prefix.'-'.$year.'-'.str_pad((string) $number, 6, '0', STR_PAD_LEFT);
    }

    private function receiptNumber(string $prefix): string
    {
        return $prefix.'-'.now()->format('Ymd').'-'.Str::upper(Str::random(10));
    }

    private function moneyCents(float|string $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    private function outstandingFeeCents(AdmissionApplication $application): int
    {
        return max(0, $this->moneyCents($application->admission_fee_amount) - $this->moneyCents($application->admission_fee_paid) + $this->moneyCents($application->admission_fee_refunded));
    }

    private function money(float $amount): string
    {
        return number_format($amount, 2, '.', '');
    }
}

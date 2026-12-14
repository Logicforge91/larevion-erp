<?php

declare(strict_types=1);

namespace App\Domain\Admissions;

use App\Domain\Admissions\Events\AdmissionApplicationApproved;
use App\Domain\Admissions\Events\AdmissionApplicationRejected;
use App\Domain\Admissions\Events\AdmissionApplicationSubmitted;
use App\Domain\Admissions\ValueObjects\ApplicationId;
use App\Domain\Admissions\ValueObjects\ApplicationStatus;
use App\Domain\Shared\Kernel\AggregateRoot;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property ApplicationId $id
 * @property string $tenant_id
 * @property string $student_name
 * @property string $student_email
 * @property string $student_phone
 * @property string $applying_for_grade
 * @property ApplicationStatus $status
 * @property array $documents
 * @property Carbon|null $submitted_at
 * @property Carbon|null $reviewed_at
 * @property string|null $reviewed_by
 * @property string|null $rejection_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class AdmissionApplication extends AggregateRoot
{
    protected $fillable = [
        'tenant_id',
        'student_name',
        'student_email',
        'student_phone',
        'applying_for_grade',
        'status',
        'documents',
        'submitted_at',
        'reviewed_at',
        'reviewed_by',
        'rejection_reason',
    ];

    protected $casts = [
        'documents' => 'array',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public static function submit(
        string $tenantId,
        string $studentName,
        string $studentEmail,
        string $studentPhone,
        string $applyingForGrade,
        array $documents = []
    ): self {
        $application = new self([
            'id' => ApplicationId::generate()->value,
            'tenant_id' => $tenantId,
            'student_name' => $studentName,
            'student_email' => $studentEmail,
            'student_phone' => $studentPhone,
            'applying_for_grade' => $applyingForGrade,
            'status' => ApplicationStatus::PENDING,
            'documents' => $documents,
            'submitted_at' => now(),
        ]);

        $application->record(new AdmissionApplicationSubmitted(
            $application->id->value,
            $tenantId,
            $studentName,
            $studentEmail,
            $applyingForGrade
        ));

        return $application;
    }

    public function approve(string $reviewedBy): void
    {
        if ($this->status === ApplicationStatus::APPROVED) {
            return;
        }

        $this->status = ApplicationStatus::APPROVED;
        $this->reviewed_at = now();
        $this->reviewed_by = $reviewedBy;

        $this->record(new AdmissionApplicationApproved(
            $this->id->value,
            $this->tenant_id,
            $reviewedBy
        ));
    }

    public function reject(string $reviewedBy, string $reason): void
    {
        if ($this->status === ApplicationStatus::REJECTED) {
            return;
        }

        $this->status = ApplicationStatus::REJECTED;
        $this->reviewed_at = now();
        $this->reviewed_by = $reviewedBy;
        $this->rejection_reason = $reason;

        $this->record(new AdmissionApplicationRejected(
            $this->id->value,
            $this->tenant_id,
            $reviewedBy,
            $reason
        ));
    }

    public function addDocument(string $documentType, string $filePath): void
    {
        $this->documents[] = [
            'type' => $documentType,
            'path' => $filePath,
            'uploaded_at' => now()->toISOString(),
        ];
    }

    public function isPending(): bool
    {
        return $this->status === ApplicationStatus::PENDING;
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class, 'application_id');
    }

    public function guardians(): HasMany
    {
        return $this->hasMany(ApplicationGuardian::class, 'application_id');
    }

    public function enquiries(): HasMany
    {
        return $this->hasMany(AdmissionEnquiry::class, 'application_id');
    }

    protected function serializeDate(\DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }
}

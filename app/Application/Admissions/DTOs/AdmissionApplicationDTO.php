<?php

declare(strict_types=1);

namespace App\Application\Admissions\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Admissions\AdmissionApplication;

final class AdmissionApplicationDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $studentName,
        public readonly string $studentEmail,
        public readonly string $studentPhone,
        public readonly string $applyingForGrade,
        public readonly string $status,
        public readonly array $documents,
        public readonly ?string $submittedAt,
        public readonly ?string $reviewedAt,
        public readonly ?string $reviewedBy,
        public readonly ?string $rejectionReason,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            studentName: $data['student_name'],
            studentEmail: $data['student_email'],
            studentPhone: $data['student_phone'],
            applyingForGrade: $data['applying_for_grade'],
            status: $data['status'],
            documents: $data['documents'] ?? [],
            submittedAt: $data['submitted_at'] ?? null,
            reviewedAt: $data['reviewed_at'] ?? null,
            reviewedBy: $data['reviewed_by'] ?? null,
            rejectionReason: $data['rejection_reason'] ?? null,
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(AdmissionApplication $application): self
    {
        return new self(
            id: $application->id->value,
            tenantId: $application->tenant_id,
            studentName: $application->student_name,
            studentEmail: $application->student_email,
            studentPhone: $application->student_phone,
            applyingForGrade: $application->applying_for_grade,
            status: $application->status->value,
            documents: $application->documents,
            submittedAt: $application->submitted_at?->toISOString(),
            reviewedAt: $application->reviewed_at?->toISOString(),
            reviewedBy: $application->reviewed_by,
            rejectionReason: $application->rejection_reason,
            createdAt: $application->created_at?->toISOString(),
            updatedAt: $application->updated_at?->toISOString(),
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Domain\Students;

use App\Domain\Shared\Kernel\AggregateRoot;
use App\Domain\Students\Events\StudentEnrolled;
use App\Domain\Students\Events\StudentGraduated;
use App\Domain\Students\Events\StudentPromoted;
use App\Domain\Students\Events\StudentTransferred;
use App\Domain\Students\ValueObjects\StudentId;
use App\Domain\Students\ValueObjects\StudentStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property StudentId $id
 * @property string $tenant_id
 * @property string $user_id
 * @property string $admission_number
 * @property string $first_name
 * @property string $last_name
 * @property string $date_of_birth
 * @property string $gender
 * @property string $blood_group
 * @property string $religion
 * @property string $category
 * @property StudentStatus $status
 * @property string|null $current_class_id
 * @property string|null $current_section_id
 * @property Carbon|null $admission_date
 * @property Carbon|null $graduation_date
 * @property array $address
 * @property array $emergency_contacts
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Student extends AggregateRoot
{
    protected $fillable = [
        'tenant_id',
        'user_id',
        'admission_number',
        'first_name',
        'last_name',
        'date_of_birth',
        'gender',
        'blood_group',
        'religion',
        'category',
        'status',
        'current_class_id',
        'current_section_id',
        'admission_date',
        'graduation_date',
        'address',
        'emergency_contacts',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'admission_date' => 'date',
        'graduation_date' => 'date',
        'address' => 'array',
        'emergency_contacts' => 'array',
    ];

    public static function enroll(
        string $tenantId,
        string $userId,
        string $admissionNumber,
        string $firstName,
        string $lastName,
        string $dateOfBirth,
        string $gender,
        array $address = [],
        array $emergencyContacts = []
    ): self {
        $student = new self([
            'id' => StudentId::generate()->value,
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'admission_number' => $admissionNumber,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'date_of_birth' => $dateOfBirth,
            'gender' => $gender,
            'blood_group' => '',
            'religion' => '',
            'category' => 'general',
            'status' => StudentStatus::ACTIVE,
            'address' => $address,
            'emergency_contacts' => $emergencyContacts,
            'admission_date' => now(),
        ]);

        $student->record(new StudentEnrolled(
            $student->id->value,
            $tenantId,
            $admissionNumber,
            $firstName,
            $lastName
        ));

        return $student;
    }

    public function getFullName(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function promote(string $newClassId, string $newSectionId): void
    {
        $oldClassId = $this->current_class_id;
        $oldSectionId = $this->current_section_id;

        $this->current_class_id = $newClassId;
        $this->current_section_id = $newSectionId;

        $this->record(new StudentPromoted(
            $this->id->value,
            $this->tenant_id,
            $oldClassId,
            $oldSectionId,
            $newClassId,
            $newSectionId
        ));
    }

    public function transfer(string $newTenantId, string $reason): void
    {
        $oldTenantId = $this->tenant_id;
        $this->tenant_id = $newTenantId;
        $this->status = StudentStatus::TRANSFERRED;

        $this->record(new StudentTransferred(
            $this->id->value,
            $oldTenantId,
            $newTenantId,
            $reason
        ));
    }

    public function graduate(): void
    {
        $this->status = StudentStatus::GRADUATED;
        $this->graduation_date = now();
        $this->current_class_id = null;
        $this->current_section_id = null;

        $this->record(new StudentGraduated(
            $this->id->value,
            $this->tenant_id,
            $this->admission_number
        ));
    }

    public function updateAddress(array $address): void
    {
        $this->address = $address;
    }

    public function addEmergencyContact(array $contact): void
    {
        $this->emergency_contacts[] = $contact;
    }

    public function isActive(): bool
    {
        return $this->status === StudentStatus::ACTIVE;
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class, 'student_id');
    }

    public function currentClass(): BelongsTo
    {
        return $this->belongsTo(AcademicClass::class, 'current_class_id');
    }

    public function currentSection(): BelongsTo
    {
        return $this->belongsTo(AcademicSection::class, 'current_section_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class, 'student_id');
    }

    protected function serializeDate(\DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }
}

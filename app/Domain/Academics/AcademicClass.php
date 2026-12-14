<?php

declare(strict_types=1);

namespace App\Domain\Academics;

use App\Domain\Academics\ValueObjects\AcademicClassId;
use App\Domain\Shared\Kernel\Entity;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property AcademicClassId $id
 * @property string $tenant_id
 * @property string $academic_year_id
 * @property string $academic_term_id
 * @property string $name
 * @property string $code
 * @property int $grade_level
 * @property string|null $section_id
 * @property int $capacity
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class AcademicClass extends Entity
{
    protected $fillable = [
        'tenant_id',
        'academic_year_id',
        'academic_term_id',
        'name',
        'code',
        'grade_level',
        'section_id',
        'capacity',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public static function create(
        string $tenantId,
        string $academicYearId,
        string $academicTermId,
        string $name,
        string $code,
        int $gradeLevel,
        int $capacity = 40
    ): self {
        return new self([
            'id' => AcademicClassId::generate()->value,
            'tenant_id' => $tenantId,
            'academic_year_id' => $academicYearId,
            'academic_term_id' => $academicTermId,
            'name' => $name,
            'code' => $code,
            'grade_level' => $gradeLevel,
            'capacity' => $capacity,
            'is_active' => true,
        ]);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class, 'academic_term_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(AcademicSection::class, 'section_id');
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(ClassSubject::class, 'class_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class, 'class_id');
    }

    public function getCurrentEnrollmentCount(): int
    {
        return $this->enrollments()->where('status', 'active')->count();
    }

    public function hasCapacity(): bool
    {
        return $this->getCurrentEnrollmentCount() < $this->capacity;
    }

    protected function serializeDate(\DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }
}

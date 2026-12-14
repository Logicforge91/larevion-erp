<?php

declare(strict_types=1);

namespace App\Domain\Academics;

use App\Domain\Academics\ValueObjects\SubjectId;
use App\Domain\Shared\Kernel\Entity;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property SubjectId $id
 * @property string $tenant_id
 * @property string $name
 * @property string $code
 * @property string $description
 * @property int $credits
 * @property bool $is_core
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Subject extends Entity
{
    protected $fillable = [
        'tenant_id',
        'name',
        'code',
        'description',
        'credits',
        'is_core',
        'is_active',
    ];

    protected $casts = [
        'is_core' => 'boolean',
        'is_active' => 'boolean',
    ];

    public static function create(
        string $tenantId,
        string $name,
        string $code,
        string $description = '',
        int $credits = 3,
        bool $isCore = false
    ): self {
        return new self([
            'id' => SubjectId::generate()->value,
            'tenant_id' => $tenantId,
            'name' => $name,
            'code' => $code,
            'description' => $description,
            'credits' => $credits,
            'is_core' => $isCore,
            'is_active' => true,
        ]);
    }

    public function classSubjects(): HasMany
    {
        return $this->hasMany(ClassSubject::class, 'subject_id');
    }

    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(AcademicClass::class, 'class_subjects', 'subject_id', 'class_id')
            ->withPivot('teacher_id', 'is_active')
            ->withTimestamps();
    }

    protected function serializeDate(\DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }
}

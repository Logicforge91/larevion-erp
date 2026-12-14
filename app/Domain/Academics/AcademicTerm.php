<?php

declare(strict_types=1);

namespace App\Domain\Academics;

use App\Domain\Academics\ValueObjects\AcademicTermId;
use App\Domain\Shared\Kernel\Entity;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property AcademicTermId $id
 * @property string $tenant_id
 * @property string $academic_year_id
 * @property string $name
 * @property string $code
 * @property Carbon $start_date
 * @property Carbon $end_date
 * @property int $sequence
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class AcademicTerm extends Entity
{
    protected $fillable = [
        'tenant_id',
        'academic_year_id',
        'name',
        'code',
        'start_date',
        'end_date',
        'sequence',
        'is_active',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
    ];

    public static function create(
        string $tenantId,
        string $academicYearId,
        string $name,
        string $code,
        \DateTimeInterface $startDate,
        \DateTimeInterface $endDate,
        int $sequence
    ): self {
        return new self([
            'id' => AcademicTermId::generate()->value,
            'tenant_id' => $tenantId,
            'academic_year_id' => $academicYearId,
            'name' => $name,
            'code' => $code,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'sequence' => $sequence,
            'is_active' => false,
        ]);
    }

    public function activate(): void
    {
        $this->is_active = true;
    }

    public function deactivate(): void
    {
        $this->is_active = false;
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function classes(): HasMany
    {
        return $this->hasMany(AcademicClass::class, 'academic_term_id');
    }

    public function isCurrent(): bool
    {
        $now = now();

        return $this->start_date <= $now && $this->end_date >= $now;
    }

    protected function serializeDate(\DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }
}

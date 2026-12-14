<?php

declare(strict_types=1);

namespace App\Domain\Academics;

use App\Domain\Academics\Events\AcademicYearActivated;
use App\Domain\Academics\Events\AcademicYearCreated;
use App\Domain\Academics\ValueObjects\AcademicYearId;
use App\Domain\Shared\Kernel\AggregateRoot;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property AcademicYearId $id
 * @property string $tenant_id
 * @property string $name
 * @property string $code
 * @property Carbon $start_date
 * @property Carbon $end_date
 * @property bool $is_active
 * @property array $settings
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class AcademicYear extends AggregateRoot
{
    protected $fillable = [
        'tenant_id',
        'name',
        'code',
        'start_date',
        'end_date',
        'is_active',
        'settings',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
        'settings' => 'array',
    ];

    public static function create(
        string $tenantId,
        string $name,
        string $code,
        \DateTimeInterface $startDate,
        \DateTimeInterface $endDate
    ): self {
        $year = new self([
            'id' => AcademicYearId::generate()->value,
            'tenant_id' => $tenantId,
            'name' => $name,
            'code' => $code,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'is_active' => false,
            'settings' => [],
        ]);

        $year->record(new AcademicYearCreated(
            $year->id->value,
            $tenantId,
            $name,
            $code,
            $startDate->format('Y-m-d'),
            $endDate->format('Y-m-d')
        ));

        return $year;
    }

    public function activate(): void
    {
        if ($this->is_active) {
            return;
        }

        $this->is_active = true;
        $this->record(new AcademicYearActivated(
            $this->id->value,
            $this->tenant_id
        ));
    }

    public function deactivate(): void
    {
        $this->is_active = false;
    }

    public function updateSettings(array $settings): void
    {
        $this->settings = array_merge($this->settings, $settings);
    }

    public function isCurrent(): bool
    {
        $now = now();

        return $this->start_date <= $now && $this->end_date >= $now;
    }

    public function terms(): HasMany
    {
        return $this->hasMany(AcademicTerm::class, 'academic_year_id');
    }

    protected function serializeDate(\DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }
}

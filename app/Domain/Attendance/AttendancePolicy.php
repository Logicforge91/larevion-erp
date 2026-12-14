<?php

declare(strict_types=1);

namespace App\Domain\Attendance;

use App\Domain\Attendance\ValueObjects\AttendancePolicyId;
use App\Domain\Shared\Kernel\Entity;
use Illuminate\Support\Carbon;

/**
 * @property AttendancePolicyId $id
 * @property string $tenant_id
 * @property string $name
 * @property string $description
 * @property int $minimum_attendance_percentage
 * @property int $late_threshold_minutes
 * @property int $half_day_threshold_minutes
 * @property bool $auto_mark_absent
 * @property array $rules
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class AttendancePolicy extends Entity
{
    protected $fillable = [
        'tenant_id',
        'name',
        'description',
        'minimum_attendance_percentage',
        'late_threshold_minutes',
        'half_day_threshold_minutes',
        'auto_mark_absent',
        'rules',
        'is_active',
    ];

    protected $casts = [
        'rules' => 'array',
        'is_active' => 'boolean',
    ];

    public static function create(
        string $tenantId,
        string $name,
        string $description = '',
        int $minimumAttendancePercentage = 75,
        int $lateThresholdMinutes = 15,
        int $halfDayThresholdMinutes = 120
    ): self {
        return new self([
            'id' => AttendancePolicyId::generate()->value,
            'tenant_id' => $tenantId,
            'name' => $name,
            'description' => $description,
            'minimum_attendance_percentage' => $minimumAttendancePercentage,
            'late_threshold_minutes' => $lateThresholdMinutes,
            'half_day_threshold_minutes' => $halfDayThresholdMinutes,
            'auto_mark_absent' => true,
            'rules' => [],
            'is_active' => true,
        ]);
    }

    public function updateRules(array $rules): void
    {
        $this->rules = $rules;
    }

    public function activate(): void
    {
        $this->is_active = true;
    }

    public function deactivate(): void
    {
        $this->is_active = false;
    }

    public function isStudentCompliant(int $presentCount, int $totalClasses): bool
    {
        if ($totalClasses === 0) {
            return true;
        }

        $percentage = ($presentCount / $totalClasses) * 100;

        return $percentage >= $this->minimum_attendance_percentage;
    }

    protected function serializeDate(\DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }
}

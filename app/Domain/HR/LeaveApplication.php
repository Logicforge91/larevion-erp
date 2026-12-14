<?php

declare(strict_types=1);

namespace App\Domain\HR;

use App\Domain\HR\ValueObjects\LeaveApplicationId;
use App\Domain\HR\ValueObjects\LeaveStatus;
use App\Domain\HR\ValueObjects\LeaveType;
use App\Domain\Shared\Kernel\Entity;
use Illuminate\Support\Carbon;

/**
 * @property LeaveApplicationId $id
 * @property string $tenant_id
 * @property string $employee_id
 * @property LeaveType $leave_type
 * @property Carbon $start_date
 * @property Carbon $end_date
 * @property int $total_days
 * @property LeaveStatus $status
 * @property string|null $reason
 * @property string|null $approved_by
 * @property Carbon|null $approved_at
 * @property string|null $rejection_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class LeaveApplication extends Entity
{
    protected $fillable = [
        'tenant_id',
        'employee_id',
        'leave_type',
        'start_date',
        'end_date',
        'total_days',
        'status',
        'reason',
        'approved_by',
        'approved_at',
        'rejection_reason',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'approved_at' => 'datetime',
    ];

    public static function apply(
        string $tenantId,
        string $employeeId,
        LeaveType $leaveType,
        \DateTimeInterface $startDate,
        \DateTimeInterface $endDate,
        int $totalDays,
        string $reason
    ): self {
        return new self([
            'id' => LeaveApplicationId::generate()->value,
            'tenant_id' => $tenantId,
            'employee_id' => $employeeId,
            'leave_type' => $leaveType,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'total_days' => $totalDays,
            'status' => LeaveStatus::PENDING,
            'reason' => $reason,
        ]);
    }

    public function approve(string $approvedBy): void
    {
        if ($this->status !== LeaveStatus::PENDING) {
            throw new \DomainException('Can only approve pending leave applications');
        }

        $this->status = LeaveStatus::APPROVED;
        $this->approved_by = $approvedBy;
        $this->approved_at = now();
    }

    public function reject(string $approvedBy, string $rejectionReason): void
    {
        if ($this->status !== LeaveStatus::PENDING) {
            throw new \DomainException('Can only reject pending leave applications');
        }

        $this->status = LeaveStatus::REJECTED;
        $this->approved_by = $approvedBy;
        $this->approved_at = now();
        $this->rejection_reason = $rejectionReason;
    }

    public function cancel(): void
    {
        if ($this->status !== LeaveStatus::PENDING) {
            throw new \DomainException('Can only cancel pending leave applications');
        }

        $this->status = LeaveStatus::CANCELLED;
    }

    protected function serializeDate(\DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }
}

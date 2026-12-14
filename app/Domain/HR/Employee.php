<?php

declare(strict_types=1);

namespace App\Domain\HR;

use App\Domain\HR\Events\EmployeeHired;
use App\Domain\HR\Events\EmployeePromoted;
use App\Domain\HR\Events\EmployeeTerminated;
use App\Domain\HR\ValueObjects\EmployeeId;
use App\Domain\HR\ValueObjects\EmploymentStatus;
use App\Domain\HR\ValueObjects\Money;
use App\Domain\Shared\Kernel\AggregateRoot;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property EmployeeId $id
 * @property string $tenant_id
 * @property string $user_id
 * @property string $employee_number
 * @property string $first_name
 * @property string $last_name
 * @property string $email
 * @property string $phone
 * @property string $date_of_birth
 * @property string $gender
 * @property string $marital_status
 * @property string $blood_group
 * @property string|null $department_id
 * @property string|null $designation_id
 * @property string|null $reporting_manager_id
 * @property Carbon $joining_date
 * @property EmploymentStatus $status
 * @property Money $basic_salary
 * @property string $bank_account_number
 * @property string $bank_ifsc
 * @property string $pan_number
 * @property string $aadhaar_number
 * @property string $uan_number
 * @property array $address
 * @property array $documents
 * @property Carbon|null $termination_date
 * @property string|null $termination_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Employee extends AggregateRoot
{
    protected $fillable = [
        'tenant_id',
        'user_id',
        'employee_number',
        'first_name',
        'last_name',
        'email',
        'phone',
        'date_of_birth',
        'gender',
        'marital_status',
        'blood_group',
        'department_id',
        'designation_id',
        'reporting_manager_id',
        'joining_date',
        'status',
        'basic_salary',
        'bank_account_number',
        'bank_ifsc',
        'pan_number',
        'aadhaar_number',
        'uan_number',
        'address',
        'documents',
        'termination_date',
        'termination_reason',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'joining_date' => 'date',
        'termination_date' => 'date',
        'basic_salary' => 'integer',
        'address' => 'array',
        'documents' => 'array',
    ];

    public static function hire(
        string $tenantId,
        string $userId,
        string $employeeNumber,
        string $firstName,
        string $lastName,
        string $email,
        string $phone,
        string $dateOfBirth,
        string $gender,
        \DateTimeInterface $joiningDate,
        Money $basicSalary,
        ?string $departmentId = null,
        ?string $designationId = null,
        ?string $reportingManagerId = null
    ): self {
        $employee = new self([
            'id' => EmployeeId::generate()->value,
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'employee_number' => $employeeNumber,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'phone' => $phone,
            'date_of_birth' => $dateOfBirth,
            'gender' => $gender,
            'marital_status' => 'single',
            'blood_group' => '',
            'department_id' => $departmentId,
            'designation_id' => $designationId,
            'reporting_manager_id' => $reportingManagerId,
            'joining_date' => $joiningDate,
            'status' => EmploymentStatus::ACTIVE,
            'basic_salary' => $basicSalary->getAmount(),
            'bank_account_number' => '',
            'bank_ifsc' => '',
            'pan_number' => '',
            'aadhaar_number' => '',
            'uan_number' => '',
            'address' => [],
            'documents' => [],
        ]);

        $employee->record(new EmployeeHired(
            $employee->id->value,
            $tenantId,
            $employeeNumber,
            $firstName,
            $lastName,
            $email
        ));

        return $employee;
    }

    public function getFullName(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function getBasicSalary(): Money
    {
        return new Money($this->basic_salary);
    }

    public function updateBasicSalary(Money $salary): void
    {
        $this->basic_salary = $salary->getAmount();
    }

    public function promote(string $newDesignationId, Money $newSalary): void
    {
        $oldDesignationId = $this->designation_id;
        $oldSalary = $this->basic_salary;

        $this->designation_id = $newDesignationId;
        $this->basic_salary = $newSalary->getAmount();

        $this->record(new EmployeePromoted(
            $this->id->value,
            $this->tenant_id,
            $oldDesignationId,
            $newDesignationId,
            $oldSalary,
            $newSalary->getAmount()
        ));
    }

    public function transfer(string $newDepartmentId, ?string $newDesignationId = null): void
    {
        $this->department_id = $newDepartmentId;
        if ($newDesignationId) {
            $this->designation_id = $newDesignationId;
        }
    }

    public function terminate(string $reason): void
    {
        if ($this->status === EmploymentStatus::TERMINATED) {
            return;
        }

        $this->status = EmploymentStatus::TERMINATED;
        $this->termination_date = now();
        $this->termination_reason = $reason;

        $this->record(new EmployeeTerminated(
            $this->id->value,
            $this->tenant_id,
            $this->employee_number,
            $reason
        ));
    }

    public function updateAddress(array $address): void
    {
        $this->address = $address;
    }

    public function addDocument(string $type, string $path): void
    {
        $this->documents[] = [
            'type' => $type,
            'path' => $path,
            'uploaded_at' => now()->toISOString(),
        ];
    }

    public function isActive(): bool
    {
        return $this->status === EmploymentStatus::ACTIVE;
    }

    public function onboarding(): HasMany
    {
        return $this->hasMany(EmployeeOnboarding::class, 'employee_id');
    }

    public function offboarding(): HasMany
    {
        return $this->hasMany(EmployeeOffboarding::class, 'employee_id');
    }

    public function leaveApplications(): HasMany
    {
        return $this->hasMany(LeaveApplication::class, 'employee_id');
    }

    public function certifications(): HasMany
    {
        return $this->hasMany(EmployeeCertification::class, 'employee_id');
    }

    protected function serializeDate(\DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }
}

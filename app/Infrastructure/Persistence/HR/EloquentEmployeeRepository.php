<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\HR;

use App\Domain\HR\Employee;
use App\Domain\HR\Repositories\EmployeeRepository;
use App\Domain\HR\ValueObjects\EmployeeId;
use App\Domain\HR\ValueObjects\EmploymentStatus;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentEmployeeRepository extends EloquentRepository implements EmployeeRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\Employee::class);
    }

    public function findById(EmployeeId $id): ?Employee
    {
        $model = $this->modelClass::find($id->value);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(EmployeeId $id): Employee
    {
        $model = $this->modelClass::find($id->value);

        if (! $model) {
            throw new EntityNotFoundException(Employee::class, $id->value);
        }

        return $this->toEntity($model);
    }

    public function findByEmployeeNumber(string $tenantId, string $employeeNumber): ?Employee
    {
        $model = $this->modelClass::where('tenant_id', $tenantId)
            ->where('employee_number', $employeeNumber)
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    public function findByUserId(string $userId): ?Employee
    {
        $model = $this->modelClass::where('user_id', $userId)->first();

        return $model ? $this->toEntity($model) : null;
    }

    /**
     * @return Employee[]
     */
    public function findByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return Employee[]
     */
    public function findByDepartment(string $departmentId): array
    {
        return $this->modelClass::where('department_id', $departmentId)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return Employee[]
     */
    public function findByDesignation(string $designationId): array
    {
        return $this->modelClass::where('designation_id', $designationId)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return Employee[]
     */
    public function findByStatus(string $tenantId, EmploymentStatus $status): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('status', $status->value)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return Employee[]
     */
    public function findByManager(string $managerId): array
    {
        return $this->modelClass::where('reporting_manager_id', $managerId)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var Employee $entity */
        $model = $this->modelClass::find($entity->id->value) ?? new $this->modelClass;
        $model->id = $entity->id->value;
        $model->tenant_id = $entity->tenant_id;
        $model->user_id = $entity->user_id;
        $model->employee_number = $entity->employee_number;
        $model->first_name = $entity->first_name;
        $model->last_name = $entity->last_name;
        $model->email = $entity->email;
        $model->phone = $entity->phone;
        $model->date_of_birth = $entity->date_of_birth;
        $model->gender = $entity->gender;
        $model->marital_status = $entity->marital_status;
        $model->blood_group = $entity->blood_group;
        $model->department_id = $entity->department_id;
        $model->designation_id = $entity->designation_id;
        $model->reporting_manager_id = $entity->reporting_manager_id;
        $model->joining_date = $entity->joining_date;
        $model->status = $entity->status->value;
        $model->basic_salary = $entity->basic_salary;
        $model->bank_account_number = $entity->bank_account_number;
        $model->bank_ifsc = $entity->bank_ifsc;
        $model->pan_number = $entity->pan_number;
        $model->aadhaar_number = $entity->aadhaar_number;
        $model->uan_number = $entity->uan_number;
        $model->address = $entity->address;
        $model->documents = $entity->documents;
        $model->termination_date = $entity->termination_date;
        $model->termination_reason = $entity->termination_reason;

        return $model;
    }

    protected function toEntity(Model $model): Employee
    {
        $employee = new Employee([
            'id' => new EmployeeId($model->id),
            'tenant_id' => $model->tenant_id,
            'user_id' => $model->user_id,
            'employee_number' => $model->employee_number,
            'first_name' => $model->first_name,
            'last_name' => $model->last_name,
            'email' => $model->email,
            'phone' => $model->phone,
            'date_of_birth' => $model->date_of_birth,
            'gender' => $model->gender,
            'marital_status' => $model->marital_status,
            'blood_group' => $model->blood_group,
            'department_id' => $model->department_id,
            'designation_id' => $model->designation_id,
            'reporting_manager_id' => $model->reporting_manager_id,
            'joining_date' => $model->joining_date,
            'status' => new EmploymentStatus($model->status),
            'basic_salary' => $model->basic_salary,
            'bank_account_number' => $model->bank_account_number,
            'bank_ifsc' => $model->bank_ifsc,
            'pan_number' => $model->pan_number,
            'aadhaar_number' => $model->aadhaar_number,
            'uan_number' => $model->uan_number,
            'address' => $model->address ?? [],
            'documents' => $model->documents ?? [],
            'termination_date' => $model->termination_date,
            'termination_reason' => $model->termination_reason,
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ]);

        $employee->setRawAttributes($model->getAttributes(), true);

        return $employee;
    }
}

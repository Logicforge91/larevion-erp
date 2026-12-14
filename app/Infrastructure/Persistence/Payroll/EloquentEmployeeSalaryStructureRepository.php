<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Payroll;

use App\Domain\Payroll\Entities\EmployeeSalaryStructure;
use App\Domain\Payroll\Repositories\EmployeeSalaryStructureRepository;
use App\Domain\Payroll\ValueObjects\Money;
use App\Domain\Payroll\ValueObjects\PayFrequency;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentEmployeeSalaryStructureRepository extends EloquentRepository implements EmployeeSalaryStructureRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\EmployeeSalaryStructure::class);
    }

    public function findById(string $id): ?EmployeeSalaryStructure
    {
        $model = $this->modelClass::find($id);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(string $id): EmployeeSalaryStructure
    {
        $model = $this->modelClass::find($id);
        if (! $model) {
            throw new EntityNotFoundException(EmployeeSalaryStructure::class, $id);
        }

        return $this->toEntity($model);
    }

    public function findByEmployee(string $employeeId): ?EmployeeSalaryStructure
    {
        $model = $this->modelClass::where('employee_id', $employeeId)
            ->where('is_active', true)
            ->latest('effective_from')
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    public function findActiveByEmployee(string $employeeId, string $date): ?EmployeeSalaryStructure
    {
        $model = $this->modelClass::where('employee_id', $employeeId)
            ->where('is_active', true)
            ->where('effective_from', '<=', $date)
            ->where(function ($q) use ($date) {
                $q->whereNull('effective_to')->orWhere('effective_to', '>=', $date);
            })
            ->latest('effective_from')
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    /**
     * @return EmployeeSalaryStructure[]
     */
    public function findByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return EmployeeSalaryStructure[]
     */
    public function findActiveByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var EmployeeSalaryStructure $entity */
        $model = $this->modelClass::find($entity->id) ?? new $this->modelClass;
        $model->id = $entity->id;
        $model->tenant_id = $entity->tenant_id;
        $model->employee_id = $entity->employee_id;
        $model->pay_frequency = $entity->pay_frequency->value;
        $model->basic_salary = $entity->basic_salary->amount;
        $model->components = $entity->components;
        $model->effective_from = $entity->effective_from;
        $model->effective_to = $entity->effective_to;
        $model->is_active = $entity->is_active;

        return $model;
    }

    protected function toEntity(Model $model): EmployeeSalaryStructure
    {
        $structure = new EmployeeSalaryStructure([
            'id' => $model->id,
            'tenant_id' => $model->tenant_id,
            'employee_id' => $model->employee_id,
            'pay_frequency' => new PayFrequency($model->pay_frequency),
            'basic_salary' => new Money($model->basic_salary),
            'components' => $model->components ?? [],
            'effective_from' => $model->effective_from,
            'effective_to' => $model->effective_to,
            'is_active' => $model->is_active,
        ]);
        $structure->setRawAttributes($model->getAttributes(), true);

        return $structure;
    }
}

<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Payroll;

use App\Domain\Payroll\Entities\PayrollRun;
use App\Domain\Payroll\Repositories\PayrollRunRepository;
use App\Domain\Payroll\ValueObjects\Money;
use App\Domain\Payroll\ValueObjects\PayrollRunId;
use App\Domain\Payroll\ValueObjects\PayrollStatus;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentPayrollRunRepository extends EloquentRepository implements PayrollRunRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\PayrollRun::class);
    }

    public function findById(PayrollRunId $id): ?PayrollRun
    {
        $model = $this->modelClass::find($id->value);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(PayrollRunId $id): PayrollRun
    {
        $model = $this->modelClass::find($id->value);
        if (! $model) {
            throw new EntityNotFoundException(PayrollRun::class, $id->value);
        }

        return $this->toEntity($model);
    }

    /**
     * @return PayrollRun[]
     */
    public function findByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->orderBy('period_start', 'desc')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return PayrollRun[]
     */
    public function findByStatus(string $tenantId, PayrollStatus $status): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('status', $status->value)
            ->orderBy('period_start', 'desc')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return PayrollRun[]
     */
    public function findByDateRange(string $tenantId, string $startDate, string $endDate): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->whereBetween('period_start', [$startDate, $endDate])
            ->orderBy('period_start', 'desc')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var PayrollRun $entity */
        $model = $this->modelClass::find($entity->id->value) ?? new $this->modelClass;
        $model->id = $entity->id->value;
        $model->tenant_id = $entity->tenant_id;
        $model->name = $entity->name;
        $model->period_start = $entity->period_start;
        $model->period_end = $entity->period_end;
        $model->status = $entity->status->value;
        $model->employee_ids = $entity->employee_ids;
        $model->processed_by = $entity->processed_by;
        $model->processed_at = $entity->processed_at;
        $model->total_gross = $entity->total_gross->amount;
        $model->total_deductions = $entity->total_deductions->amount;
        $model->total_net = $entity->total_net->amount;
        $model->employee_count = $entity->employee_count;

        return $model;
    }

    protected function toEntity(Model $model): PayrollRun
    {
        $run = new PayrollRun([
            'id' => new PayrollRunId($model->id),
            'tenant_id' => $model->tenant_id,
            'name' => $model->name,
            'period_start' => $model->period_start,
            'period_end' => $model->period_end,
            'status' => new PayrollStatus($model->status),
            'employee_ids' => $model->employee_ids ?? [],
            'processed_by' => $model->processed_by,
            'processed_at' => $model->processed_at,
            'total_gross' => new Money($model->total_gross),
            'total_deductions' => new Money($model->total_deductions),
            'total_net' => new Money($model->total_net),
            'employee_count' => $model->employee_count,
        ]);
        $run->setRawAttributes($model->getAttributes(), true);

        return $run;
    }
}

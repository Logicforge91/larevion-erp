<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Finance;

use App\Domain\Finance\FeeInvoice;
use App\Domain\Finance\Repositories\FeeInvoiceRepository;
use App\Domain\Finance\ValueObjects\InvoiceId;
use App\Domain\Finance\ValueObjects\InvoiceStatus;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentFeeInvoiceRepository extends EloquentRepository implements FeeInvoiceRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\FeeInvoice::class);
    }

    public function findById(InvoiceId $id): ?FeeInvoice
    {
        $model = $this->modelClass::find($id->value);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(InvoiceId $id): FeeInvoice
    {
        $model = $this->modelClass::find($id->value);

        if (! $model) {
            throw new EntityNotFoundException(FeeInvoice::class, $id->value);
        }

        return $this->toEntity($model);
    }

    public function findByInvoiceNumber(string $tenantId, string $invoiceNumber): ?FeeInvoice
    {
        $model = $this->modelClass::where('tenant_id', $tenantId)
            ->where('invoice_number', $invoiceNumber)
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    /**
     * @return FeeInvoice[]
     */
    public function findByStudent(string $studentId): array
    {
        return $this->modelClass::where('student_id', $studentId)
            ->orderBy('issue_date', 'desc')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return FeeInvoice[]
     */
    public function findByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return FeeInvoice[]
     */
    public function findByStatus(string $tenantId, InvoiceStatus $status): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('status', $status->value)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return FeeInvoice[]
     */
    public function findOverdueByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('status', InvoiceStatus::OVERDUE)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return FeeInvoice[]
     */
    public function findByDateRange(string $tenantId, \DateTimeInterface $startDate, \DateTimeInterface $endDate): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->whereBetween('issue_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var FeeInvoice $entity */
        $model = $this->modelClass::find($entity->id->value) ?? new $this->modelClass;
        $model->id = $entity->id->value;
        $model->tenant_id = $entity->tenant_id;
        $model->student_id = $entity->student_id;
        $model->invoice_number = $entity->invoice_number;
        $model->total_amount = $entity->total_amount;
        $model->paid_amount = $entity->paid_amount;
        $model->balance_amount = $entity->balance_amount;
        $model->status = $entity->status->value;
        $model->issue_date = $entity->issue_date;
        $model->due_date = $entity->due_date;
        $model->paid_at = $entity->paid_at;
        $model->items = $entity->items;
        $model->notes = $entity->notes;

        return $model;
    }

    protected function toEntity(Model $model): FeeInvoice
    {
        $invoice = new FeeInvoice([
            'id' => new InvoiceId($model->id),
            'tenant_id' => $model->tenant_id,
            'student_id' => $model->student_id,
            'invoice_number' => $model->invoice_number,
            'total_amount' => $model->total_amount,
            'paid_amount' => $model->paid_amount,
            'balance_amount' => $model->balance_amount,
            'status' => new InvoiceStatus($model->status),
            'issue_date' => $model->issue_date,
            'due_date' => $model->due_date,
            'paid_at' => $model->paid_at,
            'items' => $model->items ?? [],
            'notes' => $model->notes,
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ]);

        $invoice->setRawAttributes($model->getAttributes(), true);

        return $invoice;
    }
}

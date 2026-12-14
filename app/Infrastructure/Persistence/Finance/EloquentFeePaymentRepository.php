<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Finance;

use App\Domain\Finance\FeePayment;
use App\Domain\Finance\Repositories\FeePaymentRepository;
use App\Domain\Finance\ValueObjects\PaymentId;
use App\Domain\Finance\ValueObjects\PaymentMethod;
use App\Domain\Finance\ValueObjects\PaymentStatus;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentFeePaymentRepository extends EloquentRepository implements FeePaymentRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\FeePayment::class);
    }

    public function findById(PaymentId $id): ?FeePayment
    {
        $model = $this->modelClass::find($id->value);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(PaymentId $id): FeePayment
    {
        $model = $this->modelClass::find($id->value);

        if (! $model) {
            throw new EntityNotFoundException(FeePayment::class, $id->value);
        }

        return $this->toEntity($model);
    }

    public function findByPaymentNumber(string $tenantId, string $paymentNumber): ?FeePayment
    {
        $model = $this->modelClass::where('tenant_id', $tenantId)
            ->where('payment_number', $paymentNumber)
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    /**
     * @return FeePayment[]
     */
    public function findByInvoice(string $invoiceId): array
    {
        return $this->modelClass::where('invoice_id', $invoiceId)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return FeePayment[]
     */
    public function findByStudent(string $studentId): array
    {
        return $this->modelClass::where('student_id', $studentId)
            ->orderBy('paid_at', 'desc')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return FeePayment[]
     */
    public function findByStatus(string $tenantId, PaymentStatus $status): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('status', $status->value)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return FeePayment[]
     */
    public function findByDateRange(string $tenantId, \DateTimeInterface $startDate, \DateTimeInterface $endDate): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->whereBetween('paid_at', [$startDate->format('Y-m-d H:i:s'), $endDate->format('Y-m-d H:i:s')])
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var FeePayment $entity */
        $model = $this->modelClass::find($entity->id->value) ?? new $this->modelClass;
        $model->id = $entity->id->value;
        $model->tenant_id = $entity->tenant_id;
        $model->student_id = $entity->student_id;
        $model->invoice_id = $entity->invoice_id;
        $model->payment_number = $entity->payment_number;
        $model->amount = $entity->amount;
        $model->method = $entity->method->value;
        $model->status = $entity->status->value;
        $model->transaction_id = $entity->transaction_id;
        $model->gateway_response = $entity->gateway_response;
        $model->paid_at = $entity->paid_at;

        return $model;
    }

    protected function toEntity(Model $model): FeePayment
    {
        $payment = new FeePayment([
            'id' => new PaymentId($model->id),
            'tenant_id' => $model->tenant_id,
            'student_id' => $model->student_id,
            'invoice_id' => $model->invoice_id,
            'payment_number' => $model->payment_number,
            'amount' => $model->amount,
            'method' => new PaymentMethod($model->method),
            'status' => new PaymentStatus($model->status),
            'transaction_id' => $model->transaction_id,
            'gateway_response' => $model->gateway_response,
            'paid_at' => $model->paid_at,
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ]);

        $payment->setRawAttributes($model->getAttributes(), true);

        return $payment;
    }
}

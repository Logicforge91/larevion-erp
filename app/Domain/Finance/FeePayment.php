<?php

declare(strict_types=1);

namespace App\Domain\Finance;

use App\Domain\Finance\ValueObjects\Money;
use App\Domain\Finance\ValueObjects\PaymentId;
use App\Domain\Finance\ValueObjects\PaymentMethod;
use App\Domain\Finance\ValueObjects\PaymentStatus;
use App\Domain\Shared\Kernel\Entity;
use Illuminate\Support\Carbon;

/**
 * @property PaymentId $id
 * @property string $tenant_id
 * @property string $student_id
 * @property string $invoice_id
 * @property string $payment_number
 * @property Money $amount
 * @property PaymentMethod $method
 * @property PaymentStatus $status
 * @property string|null $transaction_id
 * @property string|null $gateway_response
 * @property Carbon|null $paid_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class FeePayment extends Entity
{
    protected $fillable = [
        'tenant_id',
        'student_id',
        'invoice_id',
        'payment_number',
        'amount',
        'method',
        'status',
        'transaction_id',
        'gateway_response',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'integer',
        'paid_at' => 'datetime',
    ];

    public static function create(
        string $tenantId,
        string $studentId,
        string $invoiceId,
        string $paymentNumber,
        Money $amount,
        PaymentMethod $method,
        ?string $transactionId = null
    ): self {
        return new self([
            'id' => PaymentId::generate()->value,
            'tenant_id' => $tenantId,
            'student_id' => $studentId,
            'invoice_id' => $invoiceId,
            'payment_number' => $paymentNumber,
            'amount' => $amount->getAmount(),
            'method' => $method,
            'status' => PaymentStatus::PENDING,
            'transaction_id' => $transactionId,
        ]);
    }

    public function getAmount(): Money
    {
        return new Money($this->amount, $this->getCurrency());
    }

    public function markCompleted(?string $gatewayResponse = null): void
    {
        $this->status = PaymentStatus::COMPLETED;
        $this->paid_at = now();
        $this->gateway_response = $gatewayResponse;
    }

    public function markFailed(?string $gatewayResponse = null): void
    {
        $this->status = PaymentStatus::FAILED;
        $this->gateway_response = $gatewayResponse;
    }

    public function markRefunded(): void
    {
        $this->status = PaymentStatus::REFUNDED;
    }

    protected function getCurrency(): string
    {
        return 'INR';
    }

    protected function serializeDate(\DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }
}

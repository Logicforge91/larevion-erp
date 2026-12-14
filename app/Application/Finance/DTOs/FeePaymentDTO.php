<?php

declare(strict_types=1);

namespace App\Application\Finance\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Finance\FeePayment;

final class FeePaymentDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $studentId,
        public readonly string $invoiceId,
        public readonly string $paymentNumber,
        public readonly int $amount,
        public readonly string $method,
        public readonly string $status,
        public readonly ?string $transactionId,
        public readonly ?string $gatewayResponse,
        public readonly ?string $paidAt,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            studentId: $data['student_id'],
            invoiceId: $data['invoice_id'],
            paymentNumber: $data['payment_number'],
            amount: $data['amount'],
            method: $data['method'],
            status: $data['status'],
            transactionId: $data['transaction_id'] ?? null,
            gatewayResponse: $data['gateway_response'] ?? null,
            paidAt: $data['paid_at'] ?? null,
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(FeePayment $payment): self
    {
        return new self(
            id: $payment->id->value,
            tenantId: $payment->tenant_id,
            studentId: $payment->student_id,
            invoiceId: $payment->invoice_id,
            paymentNumber: $payment->payment_number,
            amount: $payment->amount,
            method: $payment->method->value,
            status: $payment->status->value,
            transactionId: $payment->transaction_id,
            gatewayResponse: $payment->gateway_response,
            paidAt: $payment->paid_at?->toISOString(),
            createdAt: $payment->created_at?->toISOString(),
            updatedAt: $payment->updated_at?->toISOString(),
        );
    }
}

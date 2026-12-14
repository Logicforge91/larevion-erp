<?php

declare(strict_types=1);

namespace App\Domain\Finance;

use App\Domain\Finance\Events\FeeInvoiceCreated;
use App\Domain\Finance\Events\FeeInvoiceOverdue;
use App\Domain\Finance\Events\FeeInvoicePaid;
use App\Domain\Finance\ValueObjects\InvoiceId;
use App\Domain\Finance\ValueObjects\InvoiceStatus;
use App\Domain\Finance\ValueObjects\Money;
use App\Domain\Shared\Kernel\AggregateRoot;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property InvoiceId $id
 * @property string $tenant_id
 * @property string $student_id
 * @property string $invoice_number
 * @property Money $total_amount
 * @property Money $paid_amount
 * @property Money $balance_amount
 * @property InvoiceStatus $status
 * @property Carbon $issue_date
 * @property Carbon $due_date
 * @property Carbon|null $paid_at
 * @property array $items
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class FeeInvoice extends AggregateRoot
{
    protected $fillable = [
        'tenant_id',
        'student_id',
        'invoice_number',
        'total_amount',
        'paid_amount',
        'balance_amount',
        'status',
        'issue_date',
        'due_date',
        'paid_at',
        'items',
        'notes',
    ];

    protected $casts = [
        'total_amount' => 'integer',
        'paid_amount' => 'integer',
        'balance_amount' => 'integer',
        'issue_date' => 'date',
        'due_date' => 'date',
        'paid_at' => 'datetime',
        'items' => 'array',
    ];

    public static function create(
        string $tenantId,
        string $studentId,
        string $invoiceNumber,
        Money $totalAmount,
        \DateTimeInterface $issueDate,
        \DateTimeInterface $dueDate,
        array $items = [],
        ?string $notes = null
    ): self {
        $invoice = new self([
            'id' => InvoiceId::generate()->value,
            'tenant_id' => $tenantId,
            'student_id' => $studentId,
            'invoice_number' => $invoiceNumber,
            'total_amount' => $totalAmount->getAmount(),
            'paid_amount' => 0,
            'balance_amount' => $totalAmount->getAmount(),
            'status' => InvoiceStatus::PENDING,
            'issue_date' => $issueDate,
            'due_date' => $dueDate,
            'items' => $items,
            'notes' => $notes,
        ]);

        $invoice->record(new FeeInvoiceCreated(
            $invoice->id->value,
            $tenantId,
            $studentId,
            $invoiceNumber,
            $totalAmount->getAmount(),
            $issueDate->format('Y-m-d'),
            $dueDate->format('Y-m-d')
        ));

        return $invoice;
    }

    public function getTotalAmount(): Money
    {
        return new Money($this->total_amount, $this->getCurrency());
    }

    public function getPaidAmount(): Money
    {
        return new Money($this->paid_amount, $this->getCurrency());
    }

    public function getBalanceAmount(): Money
    {
        return new Money($this->balance_amount, $this->getCurrency());
    }

    public function applyPayment(Money $amount): void
    {
        if ($amount->getAmount() > $this->balance_amount) {
            throw new \DomainException('Payment amount exceeds balance');
        }

        $this->paid_amount += $amount->getAmount();
        $this->balance_amount -= $amount->getAmount();

        if ($this->balance_amount <= 0) {
            $this->status = InvoiceStatus::PAID;
            $this->paid_at = now();
            $this->record(new FeeInvoicePaid(
                $this->id->value,
                $this->tenant_id,
                $this->student_id,
                $this->paid_amount
            ));
        } elseif ($this->paid_amount > 0) {
            $this->status = InvoiceStatus::PARTIALLY_PAID;
        }
    }

    public function markOverdue(): void
    {
        if ($this->status === InvoiceStatus::PENDING || $this->status === InvoiceStatus::PARTIALLY_PAID) {
            $this->status = InvoiceStatus::OVERDUE;
            $this->record(new FeeInvoiceOverdue(
                $this->id->value,
                $this->tenant_id,
                $this->student_id,
                $this->balance_amount
            ));
        }
    }

    public function isOverdue(): bool
    {
        return $this->due_date->isPast() && $this->balance_amount > 0;
    }

    public function items(): HasMany
    {
        return $this->hasMany(FeeInvoiceItem::class, 'invoice_id');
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

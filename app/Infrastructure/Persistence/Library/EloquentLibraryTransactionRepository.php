<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Library;

use App\Domain\Library\Entities\LibraryTransaction;
use App\Domain\Library\Repositories\LibraryTransactionRepository;
use App\Domain\Library\ValueObjects\TransactionStatus;
use App\Domain\Library\ValueObjects\TransactionType;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentLibraryTransactionRepository extends EloquentRepository implements LibraryTransactionRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\LibraryTransaction::class);
    }

    public function findById(string $id): ?LibraryTransaction
    {
        $model = $this->modelClass::find($id);
        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(string $id): LibraryTransaction
    {
        $model = $this->modelClass::find($id);
        if (!$model) {
            throw new EntityNotFoundException(LibraryTransaction::class, $id);
        }
        return $this->toEntity($model);
    }

    /**
     * @return LibraryTransaction[]
     */
    public function findByBook(string $bookId): array
    {
        return $this->modelClass::where('book_id', $bookId)
            ->orderBy('issue_date', 'desc')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return LibraryTransaction[]
     */
    public function findByMember(string $memberId): array
    {
        return $this->modelClass::where('member_id', $memberId)
            ->orderBy('issue_date', 'desc')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return LibraryTransaction[]
     */
    public function findByStatus(string $tenantId, TransactionStatus $status): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('status', $status->value)
            ->orderBy('issue_date', 'desc')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return LibraryTransaction[]
     */
    public function findByType(string $tenantId, TransactionType $type): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('type', $type->value)
            ->orderBy('issue_date', 'desc')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return LibraryTransaction[]
     */
    public function findByDateRange(string $tenantId, string $startDate, string $endDate): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->whereBetween('issue_date', [$startDate, $endDate])
            ->orderBy('issue_date', 'desc')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return LibraryTransaction[]
     */
    public function findOverdue(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('status', TransactionStatus::OVERDUE)
            ->orderBy('issue_date', 'desc')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return LibraryTransaction[]
     */
    public function findPendingReturns(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('type', TransactionType::ISSUE)
            ->where('status', TransactionStatus::PENDING)
            ->orderBy('issue_date', 'desc')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var LibraryTransaction $entity */
        $model = $this->modelClass::find($entity->id) ?? new $this->modelClass();
        $model->id = $entity->id;
        $model->tenant_id = $entity->tenant_id;
        $model->book_id = $entity->book_id;
        $model->member_id = $entity->member_id;
        $model->type = $entity->type->value;
        $model->status = $entity->status->value;
        $model->issue_date = $entity->issue_date;
        $model->due_date = $entity->due_date;
        $model->return_date = $entity->return_date;
        $model->fine_amount = $entity->fine_amount;
        $model->fine_paid = $entity->fine_paid;
        $model->notes = $entity->notes;
        $model->processed_by = $entity->processed_by;
        return $model;
    }

    protected function toEntity(Model $model): LibraryTransaction
    {
        $transaction = new LibraryTransaction([
            'id' => $model->id,
            'tenant_id' => $model->tenant_id,
            'book_id' => $model->book_id,
            'member_id' => $model->member_id,
            'type' => new TransactionType($model->type),
            'status' => new TransactionStatus($model->status),
            'issue_date' => $model->issue_date,
            'due_date' => $model->due_date,
            'return_date' => $model->return_date,
            'fine_amount' => $model->fine_amount,
            'fine_paid' => $model->fine_paid,
            'notes' => $model->notes,
            'processed_by' => $model->processed_by,
        ]);
        $transaction->setRawAttributes($model->getAttributes(), true);
        return $transaction;
    }
}
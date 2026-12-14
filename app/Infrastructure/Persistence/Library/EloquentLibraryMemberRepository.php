<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Library;

use App\Domain\Library\Entities\LibraryMember;
use App\Domain\Library\Repositories\LibraryMemberRepository;
use App\Domain\Library\ValueObjects\LibraryMemberId;
use App\Domain\Library\ValueObjects\MemberStatus;
use App\Domain\Library\ValueObjects\MemberType;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentLibraryMemberRepository extends EloquentRepository implements LibraryMemberRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\LibraryMember::class);
    }

    public function findById(LibraryMemberId $id): ?LibraryMember
    {
        $model = $this->modelClass::find($id->value);
        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(LibraryMemberId $id): LibraryMember
    {
        $model = $this->modelClass::find($id->value);
        if (!$model) {
            throw new EntityNotFoundException(LibraryMember::class, $id->value);
        }
        return $this->toEntity($model);
    }

    public function findByMemberNumber(string $tenantId, string $memberNumber): ?LibraryMember
    {
        $model = $this->modelClass::where('tenant_id', $tenantId)
            ->where('member_number', $memberNumber)
            ->first();
        return $model ? $this->toEntity($model) : null;
    }

    public function findByUserId(string $userId): ?LibraryMember
    {
        $model = $this->modelClass::where('user_id', $userId)->first();
        return $model ? $this->toEntity($model) : null;
    }

    /**
     * @return LibraryMember[]
     */
    public function findByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->orderBy('member_number')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return LibraryMember[]
     */
    public function findByStatus(string $tenantId, MemberStatus $status): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('status', $status->value)
            ->orderBy('member_number')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return LibraryMember[]
     */
    public function findByType(string $tenantId, MemberType $type): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('member_type', $type->value)
            ->orderBy('member_number')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return LibraryMember[]
     */
    public function findActiveMembers(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('status', MemberStatus::ACTIVE)
            ->orderBy('member_number')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var LibraryMember $entity */
        $model = $this->modelClass::find($entity->id->value) ?? new $this->modelClass();
        $model->id = $entity->id->value;
        $model->tenant_id = $entity->tenant_id;
        $model->member_number = $entity->member_number;
        $model->user_id = $entity->user_id;
        $model->first_name = $entity->first_name;
        $model->last_name = $entity->last_name;
        $model->email = $entity->email;
        $model->phone = $entity->phone;
        $model->member_type = $entity->member_type->value;
        $model->class_or_department = $entity->class_or_department;
        $model->status = $entity->status->value;
        $model->membership_start_date = $entity->membership_start_date;
        $model->membership_expiry_date = $entity->membership_expiry_date;
        $model->books_issued = $entity->books_issued;
        $model->max_books_allowed = $entity->max_books_allowed;
        $model->total_fine = $entity->total_fine;
        $model->fine_paid = $entity->fine_paid;
        $model->borrowing_history = $entity->borrowing_history;
        return $model;
    }

    protected function toEntity(Model $model): LibraryMember
    {
        $member = new LibraryMember([
            'id' => new LibraryMemberId($model->id),
            'tenant_id' => $model->tenant_id,
            'member_number' => $model->member_number,
            'user_id' => $model->user_id,
            'first_name' => $model->first_name,
            'last_name' => $model->last_name,
            'email' => $model->email,
            'phone' => $model->phone,
            'member_type' => new MemberType($model->member_type),
            'class_or_department' => $model->class_or_department,
            'status' => new MemberStatus($model->status),
            'membership_start_date' => $model->membership_start_date,
            'membership_expiry_date' => $model->membership_expiry_date,
            'books_issued' => $model->books_issued,
            'max_books_allowed' => $model->max_books_allowed,
            'total_fine' => $model->total_fine,
            'fine_paid' => $model->fine_paid,
            'borrowing_history' => $model->borrowing_history ?? [],
        ]);
        $member->setRawAttributes($model->getAttributes(), true);
        return $member;
    }
}
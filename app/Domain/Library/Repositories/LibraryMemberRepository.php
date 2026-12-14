<?php

declare(strict_types=1);

namespace App\Domain\Library\Repositories;

use App\Domain\Library\Entities\LibraryMember;
use App\Domain\Library\ValueObjects\LibraryMemberId;
use App\Domain\Library\ValueObjects\MemberStatus;
use App\Domain\Library\ValueObjects\MemberType;
use App\Domain\Shared\Kernel\Repository;

/**
 * @extends Repository<LibraryMember>
 */
interface LibraryMemberRepository extends Repository
{
    public function findById(LibraryMemberId $id): ?LibraryMember;

    public function findByIdOrFail(LibraryMemberId $id): LibraryMember;

    public function findByMemberNumber(string $tenantId, string $memberNumber): ?LibraryMember;

    public function findByUserId(string $userId): ?LibraryMember;

    /**
     * @return LibraryMember[]
     */
    public function findByTenant(string $tenantId): array;

    /**
     * @return LibraryMember[]
     */
    public function findByStatus(string $tenantId, MemberStatus $status): array;

    /**
     * @return LibraryMember[]
     */
    public function findByType(string $tenantId, MemberType $type): array;

    /**
     * @return LibraryMember[]
     */
    public function findActiveMembers(string $tenantId): array;
}
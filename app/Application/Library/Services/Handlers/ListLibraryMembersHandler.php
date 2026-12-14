<?php

declare(strict_types=1);

namespace App\Application\Library\Services\Handlers;

use App\Application\Library\DTOs\LibraryMemberDTO;
use App\Application\Library\Queries\ListLibraryMembersQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Library\Repositories\LibraryMemberRepository;
use App\Domain\Library\ValueObjects\MemberStatus;
use App\Domain\Library\ValueObjects\MemberType;

final class ListLibraryMembersHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly LibraryMemberRepository $repository,
    ) {}

    /**
     * @return LibraryMemberDTO[]
     */
    public function handle(Query $query): mixed
    {
        if (! $query instanceof ListLibraryMembersQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }
        if ($query->status) {
            $members = $this->repository->findByStatus($query->tenantId, new MemberStatus($query->status));
        } elseif ($query->type) {
            $members = $this->repository->findByType($query->tenantId, new MemberType($query->type));
        } elseif ($query->activeOnly) {
            $members = $this->repository->findActiveMembers($query->tenantId);
        } else {
            $members = $this->repository->findByTenant($query->tenantId);
        }

        // Pagination
        $offset = ($query->page - 1) * $query->perPage;
        $members = array_slice($members, $offset, $query->perPage);

        return array_map(fn ($m) => LibraryMemberDTO::fromEntity($m), $members);
    }
}

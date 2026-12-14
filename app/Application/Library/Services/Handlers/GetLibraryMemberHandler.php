<?php

declare(strict_types=1);

namespace App\Application\Library\Services\Handlers;

use App\Application\Library\DTOs\LibraryMemberDTO;
use App\Application\Library\Queries\GetLibraryMemberQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Library\Repositories\LibraryMemberRepository;
use App\Domain\Library\ValueObjects\LibraryMemberId;

final class GetLibraryMemberHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly LibraryMemberRepository $repository,
    ) {}

    public function handle(Query $query): mixed
    {
        if (! $query instanceof GetLibraryMemberQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }
        $member = $this->repository->findByIdOrFail(new LibraryMemberId($query->memberId));

        if ($query->tenantId !== $member->tenant_id) {
            throw new \DomainException('Library member not found');
        }

        return LibraryMemberDTO::fromEntity($member);
    }
}

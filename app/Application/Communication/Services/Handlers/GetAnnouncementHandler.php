<?php

declare(strict_types=1);

namespace App\Application\Communication\Services\Handlers;

use App\Application\Communication\DTOs\AnnouncementDTO;
use App\Application\Communication\Queries\GetAnnouncementQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Communication\Repositories\AnnouncementRepository;
use App\Domain\Communication\ValueObjects\AnnouncementId;

final class GetAnnouncementHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly AnnouncementRepository $repository,
    ) {}

    public function handle(Query $query): mixed
    {
        if (! $query instanceof GetAnnouncementQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }

        return $this->getAnnouncement($query);
    }

    private function getAnnouncement(GetAnnouncementQuery $query): AnnouncementDTO
    {
        $announcement = $this->repository->findByIdOrFail(new AnnouncementId($query->announcementId));

        if ($query->tenantId !== $announcement->tenant_id) {
            throw new \DomainException('Announcement not found');
        }

        return AnnouncementDTO::fromEntity($announcement);
    }
}

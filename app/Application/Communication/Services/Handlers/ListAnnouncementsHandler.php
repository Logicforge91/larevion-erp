<?php

declare(strict_types=1);

namespace App\Application\Communication\Services\Handlers;

use App\Application\Communication\DTOs\AnnouncementDTO;
use App\Application\Communication\Queries\ListAnnouncementsQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Communication\Repositories\AnnouncementRepository;
use App\Domain\Communication\ValueObjects\AudienceType;

final class ListAnnouncementsHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly AnnouncementRepository $repository,
    ) {}

    public function handle(Query $query): mixed
    {
        if (! $query instanceof ListAnnouncementsQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }

        return $this->listAnnouncements($query);
    }

    /**
     * @return AnnouncementDTO[]
     */
    private function listAnnouncements(ListAnnouncementsQuery $query): array
    {
        if ($query->publishedOnly) {
            $announcements = $this->repository->findPublished($query->tenantId);
        } elseif ($query->audience) {
            $announcements = $this->repository->findByAudience($query->tenantId, new AudienceType($query->audience));
        } else {
            $announcements = $this->repository->findByTenant($query->tenantId);
        }

        $offset = ($query->page - 1) * $query->perPage;
        $announcements = array_slice($announcements, $offset, $query->perPage);

        return array_map(fn ($a) => AnnouncementDTO::fromEntity($a), $announcements);
    }
}

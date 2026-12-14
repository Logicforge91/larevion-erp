<?php

declare(strict_types=1);

namespace App\Domain\Communication\Repositories;

use App\Domain\Communication\Entities\Announcement;
use App\Domain\Communication\ValueObjects\AnnouncementId;
use App\Domain\Communication\ValueObjects\AudienceType;
use App\Domain\Shared\Kernel\Repository;

/**
 * @extends Repository<Announcement>
 */
interface AnnouncementRepository extends Repository
{
    public function findById(AnnouncementId $id): ?Announcement;

    public function findByIdOrFail(AnnouncementId $id): Announcement;

    /**
     * @return Announcement[]
     */
    public function findByTenant(string $tenantId): array;

    /**
     * @return Announcement[]
     */
    public function findPublished(string $tenantId): array;

    /**
     * @return Announcement[]
     */
    public function findByAudience(string $tenantId, AudienceType $audience): array;
}

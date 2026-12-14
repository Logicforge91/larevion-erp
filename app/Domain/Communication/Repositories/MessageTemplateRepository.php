<?php

declare(strict_types=1);

namespace App\Domain\Communication\Repositories;

use App\Domain\Communication\Entities\MessageTemplate;
use App\Domain\Communication\ValueObjects\TemplateId;
use App\Domain\Shared\Kernel\Repository;

/**
 * @extends Repository<MessageTemplate>
 */
interface MessageTemplateRepository extends Repository
{
    public function findById(TemplateId $id): ?MessageTemplate;

    public function findByIdOrFail(TemplateId $id): MessageTemplate;

    public function findByName(string $tenantId, string $name): ?MessageTemplate;

    /**
     * @return MessageTemplate[]
     */
    public function findByTenant(string $tenantId): array;

    /**
     * @return MessageTemplate[]
     */
    public function findActive(string $tenantId): array;
}

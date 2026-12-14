<?php

declare(strict_types=1);

namespace App\Application\Communication\Services\Handlers;

use App\Application\Communication\DTOs\MessageTemplateDTO;
use App\Application\Communication\Queries\ListMessageTemplatesQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Communication\Repositories\MessageTemplateRepository;

final class ListMessageTemplatesHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly MessageTemplateRepository $repository,
    ) {}

    public function handle(Query $query): mixed
    {
        if (! $query instanceof ListMessageTemplatesQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }

        return $this->listTemplates($query);
    }

    /**
     * @return MessageTemplateDTO[]
     */
    private function listTemplates(ListMessageTemplatesQuery $query): array
    {
        $templates = $query->activeOnly
            ? $this->repository->findActive($query->tenantId)
            : $this->repository->findByTenant($query->tenantId);

        $offset = ($query->page - 1) * $query->perPage;
        $templates = array_slice($templates, $offset, $query->perPage);

        return array_map(fn ($t) => MessageTemplateDTO::fromEntity($t), $templates);
    }
}

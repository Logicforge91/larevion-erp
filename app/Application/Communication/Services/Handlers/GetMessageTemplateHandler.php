<?php

declare(strict_types=1);

namespace App\Application\Communication\Services\Handlers;

use App\Application\Communication\DTOs\MessageTemplateDTO;
use App\Application\Communication\Queries\GetMessageTemplateQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Communication\Repositories\MessageTemplateRepository;
use App\Domain\Communication\ValueObjects\TemplateId;

final class GetMessageTemplateHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly MessageTemplateRepository $repository,
    ) {}

    public function handle(Query $query): mixed
    {
        if (! $query instanceof GetMessageTemplateQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }

        return $this->getTemplate($query);
    }

    private function getTemplate(GetMessageTemplateQuery $query): MessageTemplateDTO
    {
        $template = $this->repository->findByIdOrFail(new TemplateId($query->templateId));

        if ($query->tenantId !== $template->tenant_id) {
            throw new \DomainException('Message template not found');
        }

        return MessageTemplateDTO::fromEntity($template);
    }
}

<?php

declare(strict_types=1);

namespace App\Application\Communication\Services\Handlers;

use App\Application\Communication\DTOs\MessageDTO;
use App\Application\Communication\Queries\GetMessageQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Communication\Repositories\MessageRepository;
use App\Domain\Communication\ValueObjects\MessageId;

final class GetMessageHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly MessageRepository $repository,
    ) {}

    public function handle(Query $query): mixed
    {
        if (! $query instanceof GetMessageQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }

        return $this->getMessage($query);
    }

    private function getMessage(GetMessageQuery $query): MessageDTO
    {
        $message = $this->repository->findByIdOrFail(new MessageId($query->messageId));

        if ($query->tenantId !== $message->tenant_id) {
            throw new \DomainException('Message not found');
        }

        return MessageDTO::fromEntity($message);
    }
}

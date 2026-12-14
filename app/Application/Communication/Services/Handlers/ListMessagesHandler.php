<?php

declare(strict_types=1);

namespace App\Application\Communication\Services\Handlers;

use App\Application\Communication\DTOs\MessageDTO;
use App\Application\Communication\Queries\ListMessagesQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Communication\Repositories\MessageRepository;
use App\Domain\Communication\ValueObjects\ChannelType;
use App\Domain\Communication\ValueObjects\MessageStatus;

final class ListMessagesHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly MessageRepository $repository,
    ) {}

    public function handle(Query $query): mixed
    {
        if (! $query instanceof ListMessagesQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }

        return $this->listMessages($query);
    }

    /**
     * @return MessageDTO[]
     */
    private function listMessages(ListMessagesQuery $query): array
    {
        if ($query->status) {
            $messages = $this->repository->findByStatus($query->tenantId, new MessageStatus($query->status));
        } elseif ($query->channel) {
            $messages = $this->repository->findByChannel($query->tenantId, new ChannelType($query->channel));
        } else {
            $messages = $this->repository->findByTenant($query->tenantId);
        }

        $offset = ($query->page - 1) * $query->perPage;
        $messages = array_slice($messages, $offset, $query->perPage);

        return array_map(fn ($m) => MessageDTO::fromEntity($m), $messages);
    }
}

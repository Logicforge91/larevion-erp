<?php

declare(strict_types=1);

namespace App\Domain\Communication\Repositories;

use App\Domain\Communication\Entities\Message;
use App\Domain\Communication\ValueObjects\ChannelType;
use App\Domain\Communication\ValueObjects\MessageId;
use App\Domain\Communication\ValueObjects\MessageStatus;
use App\Domain\Shared\Kernel\Repository;

/**
 * @extends Repository<Message>
 */
interface MessageRepository extends Repository
{
    public function findById(MessageId $id): ?Message;

    public function findByIdOrFail(MessageId $id): Message;

    /**
     * @return Message[]
     */
    public function findByTenant(string $tenantId): array;

    /**
     * @return Message[]
     */
    public function findByStatus(string $tenantId, MessageStatus $status): array;

    /**
     * @return Message[]
     */
    public function findByChannel(string $tenantId, ChannelType $channel): array;

    /**
     * @return Message[]
     */
    public function findScheduled(string $tenantId): array;
}

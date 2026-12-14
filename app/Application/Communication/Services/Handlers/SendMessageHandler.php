<?php

declare(strict_types=1);

namespace App\Application\Communication\Services\Handlers;

use App\Application\Communication\Commands\SendMessageCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Communication\Events\MessageSent;
use App\Domain\Communication\Repositories\MessageRepository;
use App\Domain\Communication\ValueObjects\MessageId;

final class SendMessageHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly MessageRepository $repository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof SendMessageCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }

        $this->transaction(function () use ($command): void {
            $message = $this->repository->findByIdOrFail(new MessageId($command->messageId));

            if ($command->tenantId !== $message->tenant_id) {
                throw new \InvalidArgumentException('Message does not belong to this tenant');
            }

            if ($command->recipientCount !== null) {
                $message->recipient_count = $command->recipientCount;
            }

            $message->send();
            $this->repository->save($message);

            $this->dispatchEvents([new MessageSent(
                messageId: $message->id->value,
                tenantId: $message->tenant_id,
                channel: $message->channel->value,
                sentAt: $message->sent_at,
            )]);
        });
    }
}

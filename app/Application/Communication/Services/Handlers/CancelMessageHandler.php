<?php

declare(strict_types=1);

namespace App\Application\Communication\Services\Handlers;

use App\Application\Communication\Commands\CancelMessageCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Communication\Events\MessageCancelled;
use App\Domain\Communication\Repositories\MessageRepository;
use App\Domain\Communication\ValueObjects\MessageId;

final class CancelMessageHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly MessageRepository $repository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof CancelMessageCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }

        $this->transaction(function () use ($command): void {
            $message = $this->repository->findByIdOrFail(new MessageId($command->messageId));

            if ($command->tenantId !== $message->tenant_id) {
                throw new \InvalidArgumentException('Message does not belong to this tenant');
            }

            $message->cancel();
            $this->repository->save($message);

            $this->dispatchEvents([new MessageCancelled(
                messageId: $message->id->value,
                tenantId: $message->tenant_id,
            )]);
        });
    }
}

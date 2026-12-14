<?php

declare(strict_types=1);

namespace App\Application\Communication\Services\Handlers;

use App\Application\Communication\Commands\ScheduleMessageCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Communication\Events\MessageScheduled;
use App\Domain\Communication\Repositories\MessageRepository;
use App\Domain\Communication\ValueObjects\MessageId;

final class ScheduleMessageHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly MessageRepository $repository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof ScheduleMessageCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }

        $this->transaction(function () use ($command): void {
            $message = $this->repository->findByIdOrFail(new MessageId($command->messageId));

            if ($command->tenantId !== $message->tenant_id) {
                throw new \InvalidArgumentException('Message does not belong to this tenant');
            }

            $message->schedule($command->scheduledAt);
            $this->repository->save($message);

            $this->dispatchEvents([new MessageScheduled(
                messageId: $message->id->value,
                tenantId: $message->tenant_id,
                scheduledAt: $message->scheduled_at,
            )]);
        });
    }
}

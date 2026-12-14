<?php

declare(strict_types=1);

namespace App\Application\Communication\Services\Handlers;

use App\Application\Communication\Commands\CreateMessageCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Communication\Entities\Message;
use App\Domain\Communication\Events\MessageCreated;
use App\Domain\Communication\Repositories\MessageRepository;

final class CreateMessageHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly MessageRepository $repository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof CreateMessageCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }

        $this->transaction(function () use ($command): void {
            $message = Message::create([
                'tenant_id' => $command->tenantId,
                'template_id' => $command->templateId,
                'subject' => $command->subject,
                'body' => $command->body,
                'type' => $command->type,
                'channel' => $command->channel,
                'audience' => $command->audience,
                'sender_id' => $command->senderId,
                'recipient_count' => $command->recipientCount,
                'scheduled_at' => $command->scheduledAt,
            ]);

            if ($command->scheduledAt !== null) {
                $message->schedule($command->scheduledAt);
            }

            $this->repository->save($message);

            $this->dispatchEvents([new MessageCreated(
                messageId: $message->id->value,
                tenantId: $message->tenant_id,
                subject: $message->subject,
                channel: $message->channel->value,
                audience: $message->audience->value,
            )]);
        });
    }
}

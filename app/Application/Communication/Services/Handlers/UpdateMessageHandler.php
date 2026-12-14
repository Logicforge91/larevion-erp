<?php

declare(strict_types=1);

namespace App\Application\Communication\Services\Handlers;

use App\Application\Communication\Commands\UpdateMessageCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Communication\Repositories\MessageRepository;
use App\Domain\Communication\ValueObjects\MessageId;

final class UpdateMessageHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly MessageRepository $repository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof UpdateMessageCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }

        $this->transaction(function () use ($command): void {
            $message = $this->repository->findByIdOrFail(new MessageId($command->messageId));

            if ($command->tenantId !== $message->tenant_id) {
                throw new \InvalidArgumentException('Message does not belong to this tenant');
            }

            $data = array_filter([
                'template_id' => $command->templateId,
                'subject' => $command->subject,
                'body' => $command->body,
                'type' => $command->type,
                'channel' => $command->channel,
                'audience' => $command->audience,
                'sender_id' => $command->senderId,
                'recipient_count' => $command->recipientCount,
                'scheduled_at' => $command->scheduledAt,
            ], fn ($value) => $value !== null);

            $message->updateDetails($data);
            $this->repository->save($message);
        });
    }
}

<?php

declare(strict_types=1);

namespace App\Application\Communication\Services\Handlers;

use App\Application\Communication\Commands\CreateMessageTemplateCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Communication\Entities\MessageTemplate;
use App\Domain\Communication\Events\MessageTemplateCreated;
use App\Domain\Communication\Repositories\MessageTemplateRepository;

final class CreateMessageTemplateHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly MessageTemplateRepository $repository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof CreateMessageTemplateCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }

        $this->transaction(function () use ($command): void {
            if ($this->repository->findByName($command->tenantId, $command->name) !== null) {
                throw new \InvalidArgumentException('Message template name already exists for this tenant');
            }

            $template = MessageTemplate::create([
                'tenant_id' => $command->tenantId,
                'name' => $command->name,
                'channel' => $command->channel,
                'subject' => $command->subject,
                'body' => $command->body,
                'is_active' => $command->isActive,
                'created_by' => $command->createdBy,
            ]);

            $this->repository->save($template);

            $this->dispatchEvents([new MessageTemplateCreated(
                templateId: $template->id->value,
                tenantId: $template->tenant_id,
                name: $template->name,
                channel: $template->channel->value,
            )]);
        });
    }
}

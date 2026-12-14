<?php

declare(strict_types=1);

namespace App\Application\Communication\Services\Handlers;

use App\Application\Communication\Commands\UpdateMessageTemplateCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Communication\Repositories\MessageTemplateRepository;
use App\Domain\Communication\ValueObjects\TemplateId;

final class UpdateMessageTemplateHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly MessageTemplateRepository $repository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof UpdateMessageTemplateCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }

        $this->transaction(function () use ($command): void {
            $template = $this->repository->findByIdOrFail(new TemplateId($command->templateId));

            if ($command->tenantId !== $template->tenant_id) {
                throw new \InvalidArgumentException('Message template does not belong to this tenant');
            }

            $data = array_filter([
                'name' => $command->name,
                'channel' => $command->channel,
                'subject' => $command->subject,
                'body' => $command->body,
                'is_active' => $command->isActive,
                'created_by' => $command->createdBy,
            ], fn ($value) => $value !== null);

            $template->updateDetails($data);
            $this->repository->save($template);
        });
    }
}

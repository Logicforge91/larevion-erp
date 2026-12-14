<?php

declare(strict_types=1);

namespace App\Application\Communication\Services\Handlers;

use App\Application\Communication\Commands\CreateAnnouncementCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Communication\Entities\Announcement;
use App\Domain\Communication\Events\AnnouncementCreated;
use App\Domain\Communication\Repositories\AnnouncementRepository;

final class CreateAnnouncementHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly AnnouncementRepository $repository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof CreateAnnouncementCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }

        $this->transaction(function () use ($command): void {
            $announcement = Announcement::create([
                'tenant_id' => $command->tenantId,
                'title' => $command->title,
                'body' => $command->body,
                'audience' => $command->audience,
                'created_by' => $command->createdBy,
            ]);

            $this->repository->save($announcement);

            $this->dispatchEvents([new AnnouncementCreated(
                announcementId: $announcement->id->value,
                tenantId: $announcement->tenant_id,
                title: $announcement->title,
                audience: $announcement->audience->value,
            )]);
        });
    }
}

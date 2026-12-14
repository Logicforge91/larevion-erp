<?php

declare(strict_types=1);

namespace App\Application\Communication\Services\Handlers;

use App\Application\Communication\Commands\PublishAnnouncementCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Communication\Events\AnnouncementPublished;
use App\Domain\Communication\Repositories\AnnouncementRepository;
use App\Domain\Communication\ValueObjects\AnnouncementId;

final class PublishAnnouncementHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly AnnouncementRepository $repository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof PublishAnnouncementCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }

        $this->transaction(function () use ($command): void {
            $announcement = $this->repository->findByIdOrFail(new AnnouncementId($command->announcementId));

            if ($command->tenantId !== $announcement->tenant_id) {
                throw new \InvalidArgumentException('Announcement does not belong to this tenant');
            }

            $announcement->publish();
            $this->repository->save($announcement);

            $this->dispatchEvents([new AnnouncementPublished(
                announcementId: $announcement->id->value,
                tenantId: $announcement->tenant_id,
                publishedAt: $announcement->published_at,
            )]);
        });
    }
}

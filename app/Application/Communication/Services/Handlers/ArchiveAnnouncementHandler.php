<?php

declare(strict_types=1);

namespace App\Application\Communication\Services\Handlers;

use App\Application\Communication\Commands\ArchiveAnnouncementCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Communication\Repositories\AnnouncementRepository;
use App\Domain\Communication\ValueObjects\AnnouncementId;

final class ArchiveAnnouncementHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly AnnouncementRepository $repository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof ArchiveAnnouncementCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }

        $this->transaction(function () use ($command): void {
            $announcement = $this->repository->findByIdOrFail(new AnnouncementId($command->announcementId));

            if ($command->tenantId !== $announcement->tenant_id) {
                throw new \InvalidArgumentException('Announcement does not belong to this tenant');
            }

            $announcement->archive();
            $this->repository->save($announcement);
        });
    }
}

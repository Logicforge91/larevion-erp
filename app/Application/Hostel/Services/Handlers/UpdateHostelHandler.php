<?php

declare(strict_types=1);

namespace App\Application\Hostel\Services\Handlers;

use App\Application\Hostel\Commands\UpdateHostelCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Hostel\Repositories\HostelRepository;
use App\Domain\Hostel\ValueObjects\HostelId;
use App\Domain\Hostel\ValueObjects\HostelType;

final class UpdateHostelHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly HostelRepository $repository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof UpdateHostelCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
        $hostel = $this->repository->findByIdOrFail(new HostelId($command->hostelId));

        if ($command->tenantId !== $hostel->tenant_id) {
            throw new \InvalidArgumentException('Hostel does not belong to this tenant');
        }

        $hostel->updateDetails([
            'name' => $command->name,
            'code' => $command->code,
            'description' => $command->description,
            'type' => $command->type ? new HostelType($command->type) : null,
            'address' => $command->address,
            'warden_id' => $command->wardenId,
            'warden_name' => $command->wardenName,
            'warden_phone' => $command->wardenPhone,
            'warden_email' => $command->wardenEmail,
            'total_rooms' => $command->totalRooms,
            'facilities' => $command->facilities,
            'building_name' => $command->buildingName,
            'floors' => $command->floors,
            'is_active' => $command->isActive,
        ]);

        $this->repository->save($hostel);
    }
}

<?php

declare(strict_types=1);

namespace App\Application\Hostel\Services\Handlers;

use App\Application\Hostel\Commands\CreateHostelCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Hostel\Entities\Hostel;
use App\Domain\Hostel\Events\HostelCreated;
use App\Domain\Hostel\Repositories\HostelRepository;
use App\Domain\Shared\Kernel\DomainEventBus;

final class CreateHostelHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly HostelRepository $repository,
        private readonly DomainEventBus $eventBus,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof CreateHostelCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
        $hostel = Hostel::create([
            'tenant_id' => $command->tenantId,
            'name' => $command->name,
            'code' => $command->code,
            'description' => $command->description,
            'type' => $command->type,
            'address' => $command->address,
            'warden_id' => $command->wardenId,
            'warden_name' => $command->wardenName,
            'warden_phone' => $command->wardenPhone,
            'warden_email' => $command->wardenEmail,
            'total_rooms' => $command->totalRooms,
            'total_beds' => $command->totalBeds,
            'facilities' => $command->facilities,
            'building_name' => $command->buildingName,
            'floors' => $command->floors,
        ]);

        $this->repository->save($hostel);

        $this->eventBus->dispatch(new HostelCreated(
            hostelId: $hostel->id->value,
            tenantId: $hostel->tenant_id,
            name: $hostel->name,
            code: $hostel->code,
            type: $hostel->type->value,
        ));
    }
}

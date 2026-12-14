<?php

declare(strict_types=1);

namespace App\Application\Hostel\Services\Handlers;

use App\Application\Hostel\DTOs\RoomDTO;
use App\Application\Hostel\Queries\GetRoomQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Hostel\Repositories\RoomRepository;
use App\Domain\Hostel\ValueObjects\RoomId;

final class GetRoomHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly RoomRepository $repository,
    ) {}

    public function handle(Query $query): mixed
    {
        if (! $query instanceof GetRoomQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }
        $room = $this->repository->findByIdOrFail(new RoomId($query->roomId));

        if ($query->tenantId !== $room->tenant_id) {
            throw new \DomainException('Room not found');
        }

        return RoomDTO::fromEntity($room);
    }
}

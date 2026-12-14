<?php

declare(strict_types=1);

namespace App\Application\Hostel\Services\Handlers;

use App\Application\Hostel\DTOs\RoomDTO;
use App\Application\Hostel\Queries\ListRoomsQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Hostel\Repositories\RoomRepository;
use App\Domain\Hostel\ValueObjects\RoomStatus;

final class ListRoomsHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly RoomRepository $repository,
    ) {}

    /**
     * @return RoomDTO[]
     */
    public function handle(Query $query): mixed
    {
        if (! $query instanceof ListRoomsQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }
        if ($query->hostelId) {
            $rooms = $this->repository->findByHostel($query->hostelId);
        } elseif ($query->status) {
            $rooms = $this->repository->findByStatus($query->tenantId, new RoomStatus($query->status));
        } elseif ($query->floor !== null) {
            $rooms = $this->repository->findByFloor($query->hostelId, $query->floor);
        } elseif ($query->availableOnly) {
            $rooms = $this->repository->findAvailableRooms($query->tenantId);
        } else {
            $rooms = $this->repository->findAvailableRooms($query->tenantId);
        }

        // Filter by tenant if needed
        $rooms = array_filter($rooms, fn ($r) => $r->tenant_id === $query->tenantId);

        // Pagination
        $offset = ($query->page - 1) * $query->perPage;
        $rooms = array_slice($rooms, $offset, $query->perPage);

        return array_map(fn ($r) => RoomDTO::fromEntity($r), $rooms);
    }
}

<?php

declare(strict_types=1);

namespace App\Domain\Hostel\Repositories;

use App\Domain\Hostel\Entities\Room;
use App\Domain\Hostel\ValueObjects\RoomId;
use App\Domain\Hostel\ValueObjects\RoomStatus;
use App\Domain\Shared\Kernel\Repository;

/**
 * @extends Repository<Room>
 */
interface RoomRepository extends Repository
{
    public function findById(RoomId $id): ?Room;

    public function findByIdOrFail(RoomId $id): Room;

    public function findByRoomNumber(string $hostelId, string $roomNumber): ?Room;

    /**
     * @return Room[]
     */
    public function findByHostel(string $hostelId): array;

    /**
     * @return Room[]
     */
    public function findByStatus(string $tenantId, RoomStatus $status): array;

    /**
     * @return Room[]
     */
    public function findAvailableRooms(string $tenantId): array;

    /**
     * @return Room[]
     */
    public function findByFloor(string $hostelId, int $floor): array;
}

<?php

declare(strict_types=1);

namespace App\Application\Identity\Services;

use App\Application\Identity\DTOs\UserDTO;
use App\Application\Identity\Queries\FindUserByEmailQuery;
use App\Application\Identity\Queries\GetUserQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Identity\Repositories\UserRepository;

final class UserQueryHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private UserRepository $userRepository,
    ) {}

    public function handle(Query $query): mixed
    {
        return match (true) {
            $query instanceof GetUserQuery => $this->getUser($query),
            $query instanceof FindUserByEmailQuery => $this->findByEmail($query),
            default => throw new \InvalidArgumentException('Unsupported query'),
        };
    }

    private function getUser(GetUserQuery $query): UserDTO
    {
        $user = $this->userRepository->findOrFail($query->userId);

        return UserDTO::fromEntity($user);
    }

    private function findByEmail(FindUserByEmailQuery $query): ?UserDTO
    {
        $user = $this->userRepository->findByEmail($query->email);

        return $user ? UserDTO::fromEntity($user) : null;
    }
}

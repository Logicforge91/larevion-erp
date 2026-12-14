<?php

declare(strict_types=1);

namespace App\Application\Identity\Services;

use App\Application\Identity\Commands\AssignRoleCommand;
use App\Application\Identity\Commands\CreateUserCommand;
use App\Application\Identity\DTOs\UserDTO;
use App\Application\Identity\Queries\FindUserByEmailQuery;
use App\Application\Identity\Queries\GetUserQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\CommandHandler;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Identity\Repositories\RoleRepository;
use App\Domain\Identity\Repositories\UserRepository;
use App\Domain\Identity\User;
use App\Domain\Identity\ValueObjects\Email;
use App\Domain\Identity\ValueObjects\PasswordHash;

final class UserService extends ApplicationService implements CommandHandler, QueryHandler
{
    public function __construct(
        private UserRepository $userRepository,
        private RoleRepository $roleRepository,
    ) {}

    public function handle(mixed $commandOrQuery): mixed
    {
        return match (true) {
            $commandOrQuery instanceof CreateUserCommand => $this->createUser($commandOrQuery),
            $commandOrQuery instanceof AssignRoleCommand => $this->assignRole($commandOrQuery),
            $commandOrQuery instanceof GetUserQuery => $this->getUser($commandOrQuery),
            $commandOrQuery instanceof FindUserByEmailQuery => $this->findByEmail($commandOrQuery),
            default => throw new \InvalidArgumentException('Unsupported command or query'),
        };
    }

    private function createUser(CreateUserCommand $command): UserDTO
    {
        return $this->transaction(function () use ($command) {
            if ($this->userRepository->existsByEmail($command->email)) {
                throw new \DomainException('User with this email already exists');
            }

            $user = new User([
                'name' => $command->name,
                'email' => new Email($command->email),
                'password' => PasswordHash::fromPlain($command->password),
                'email_verified' => false,
            ]);

            $this->userRepository->save($user);

            if ($command->tenantId) {
                $defaultRole = $this->roleRepository->findByName('user');
                if ($defaultRole) {
                    $user->assignRole($defaultRole->name, $command->tenantId);
                    $this->userRepository->save($user);
                }
            }

            return UserDTO::fromEntity($user);
        });
    }

    private function assignRole(AssignRoleCommand $command): void
    {
        $this->transaction(function () use ($command) {
            $user = $this->userRepository->findOrFail($command->userId);
            $role = $this->roleRepository->findByNameOrFail($command->roleName);

            $user->assignRole($role->name, $command->tenantId);
            $this->userRepository->save($user);
        });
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

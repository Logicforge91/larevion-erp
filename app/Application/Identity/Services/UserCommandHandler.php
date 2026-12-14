<?php

declare(strict_types=1);

namespace App\Application\Identity\Services;

use App\Application\Identity\Commands\AssignRoleCommand;
use App\Application\Identity\Commands\CreateUserCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Identity\Repositories\RoleRepository;
use App\Domain\Identity\Repositories\UserRepository;
use App\Domain\Identity\User;
use App\Domain\Identity\ValueObjects\Email;
use App\Domain\Identity\ValueObjects\PasswordHash;

final class UserCommandHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private UserRepository $userRepository,
        private RoleRepository $roleRepository,
    ) {}

    public function handle(Command $command): void
    {
        match (true) {
            $command instanceof CreateUserCommand => $this->createUser($command),
            $command instanceof AssignRoleCommand => $this->assignRole($command),
            default => throw new \InvalidArgumentException('Unsupported command'),
        };
    }

    private function createUser(CreateUserCommand $command): void
    {
        $this->transaction(function () use ($command) {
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
}

<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Identity\Commands\AssignRoleCommand;
use App\Application\Identity\Commands\CreateUserCommand;
use App\Application\Identity\Queries\FindUserByEmailQuery;
use App\Application\Identity\Queries\GetUserQuery;
use App\Application\Identity\Services\UserCommandHandler;
use App\Application\Identity\Services\UserQueryHandler;
use App\Application\Shared\Kernel\CommandBus;
use App\Application\Shared\Kernel\CommandHandler;
use App\Application\Shared\Kernel\QueryBus;
use App\Application\Shared\Kernel\QueryHandler;
use App\Application\Tenancy\Commands\ActivateTenantCommand;
use App\Application\Tenancy\Commands\CreateTenantCommand;
use App\Application\Tenancy\Commands\SuspendTenantCommand;
use App\Application\Tenancy\Queries\FindTenantByDomainQuery;
use App\Application\Tenancy\Queries\GetTenantQuery;
use App\Application\Tenancy\Services\TenantCommandHandler;
use App\Application\Tenancy\Services\TenantQueryHandler;
use App\Domain\Identity\Repositories\PermissionRepository;
use App\Domain\Identity\Repositories\RoleRepository;
use App\Domain\Identity\Repositories\UserRepository;
use App\Domain\Tenancy\Repositories\TenantRepository;
use App\Infrastructure\Persistence\Identity\EloquentPermissionRepository;
use App\Infrastructure\Persistence\Identity\EloquentRoleRepository;
use App\Infrastructure\Persistence\Identity\EloquentUserRepository;
use App\Infrastructure\Persistence\Tenancy\EloquentTenantRepository;
use Illuminate\Support\ServiceProvider;

class DomainServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(UserRepository::class, EloquentUserRepository::class);
        $this->app->bind(RoleRepository::class, EloquentRoleRepository::class);
        $this->app->bind(PermissionRepository::class, EloquentPermissionRepository::class);
        $this->app->bind(TenantRepository::class, EloquentTenantRepository::class);

        // Bind command/query handlers
        $this->app->bind(CommandHandler::class.'_'.CreateUserCommand::class, UserCommandHandler::class);
        $this->app->bind(CommandHandler::class.'_'.AssignRoleCommand::class, UserCommandHandler::class);
        $this->app->bind(QueryHandler::class.'_'.GetUserQuery::class, UserQueryHandler::class);
        $this->app->bind(QueryHandler::class.'_'.FindUserByEmailQuery::class, UserQueryHandler::class);

        $this->app->bind(CommandHandler::class.'_'.CreateTenantCommand::class, TenantCommandHandler::class);
        $this->app->bind(CommandHandler::class.'_'.ActivateTenantCommand::class, TenantCommandHandler::class);
        $this->app->bind(CommandHandler::class.'_'.SuspendTenantCommand::class, TenantCommandHandler::class);
        $this->app->bind(QueryHandler::class.'_'.GetTenantQuery::class, TenantQueryHandler::class);
        $this->app->bind(QueryHandler::class.'_'.FindTenantByDomainQuery::class, TenantQueryHandler::class);

        $this->app->singleton(CommandBus::class);
        $this->app->singleton(QueryBus::class);
    }

    public function boot(): void
    {
        //
    }
}

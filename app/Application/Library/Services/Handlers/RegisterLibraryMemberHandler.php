<?php

declare(strict_types=1);

namespace App\Application\Library\Services\Handlers;

use App\Application\Library\Commands\RegisterLibraryMemberCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Library\Entities\LibraryMember;
use App\Domain\Library\Events\MemberRegistered;
use App\Domain\Library\Repositories\LibraryMemberRepository;
use App\Domain\Shared\Kernel\DomainEventBus;

final class RegisterLibraryMemberHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly LibraryMemberRepository $repository,
        private readonly DomainEventBus $eventBus,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof RegisterLibraryMemberCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
        $member = LibraryMember::create([
            'tenant_id' => $command->tenantId,
            'member_number' => $command->memberNumber,
            'user_id' => $command->userId,
            'first_name' => $command->firstName,
            'last_name' => $command->lastName,
            'email' => $command->email,
            'phone' => $command->phone,
            'member_type' => $command->memberType,
            'class_or_department' => $command->classOrDepartment,
            'membership_start_date' => $command->membershipStartDate,
            'membership_expiry_date' => $command->membershipExpiryDate,
        ]);

        $this->repository->save($member);

        $this->eventBus->dispatch(new MemberRegistered(
            memberId: $member->id->value,
            tenantId: $member->tenant_id,
            memberNumber: $member->member_number,
            userId: $member->user_id,
            firstName: $member->first_name,
            lastName: $member->last_name,
            memberType: $member->member_type->value,
        ));
    }
}

<?php

declare(strict_types=1);

namespace App\Application\Library\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;
use App\Domain\Library\ValueObjects\MemberType;

final class RegisterLibraryMemberCommand implements Command
{
    public function __construct(
        public readonly string $tenantId,
        public readonly string $memberNumber,
        public readonly string $userId,
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly string $email,
        public readonly string $phone,
        public readonly MemberType $memberType,
        public readonly string $classOrDepartment,
        public readonly string $membershipStartDate,
        public readonly ?string $membershipExpiryDate,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            memberNumber: $dto->memberNumber ?? throw new \InvalidArgumentException('memberNumber is required'),
            userId: $dto->userId ?? throw new \InvalidArgumentException('userId is required'),
            firstName: $dto->firstName ?? throw new \InvalidArgumentException('firstName is required'),
            lastName: $dto->lastName ?? throw new \InvalidArgumentException('lastName is required'),
            email: $dto->email ?? throw new \InvalidArgumentException('email is required'),
            phone: $dto->phone ?? '',
            memberType: new MemberType($dto->memberType ?? MemberType::STUDENT),
            classOrDepartment: $dto->classOrDepartment ?? '',
            membershipStartDate: $dto->membershipStartDate ?? date('Y-m-d'),
            membershipExpiryDate: $dto->membershipExpiryDate,
        );
    }
}

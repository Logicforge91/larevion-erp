<?php

declare(strict_types=1);

namespace App\Domain\Shared\Kernel;

class EntityNotFoundException extends DomainException
{
    public function __construct(string $entityType, string $id)
    {
        parent::__construct(
            "{$entityType} with ID {$id} not found",
            404,
            null,
            ['entity_type' => $entityType, 'entity_id' => $id]
        );
    }
}

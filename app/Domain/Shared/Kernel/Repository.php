<?php

declare(strict_types=1);

namespace App\Domain\Shared\Kernel;

/**
 * @template T of Entity
 */
interface Repository
{
    /**
     * Find an entity by its identifier.
     */
    public function find(string $id): ?Entity;

    /**
     * Find an entity by its identifier or throw an exception.
     *
     * @throws EntityNotFoundException
     */
    public function findOrFail(string $id): Entity;

    /**
     * Save an entity.
     */
    public function save(Entity $entity): void;

    /**
     * Delete an entity.
     */
    public function delete(Entity $entity): void;

    /**
     * Check if an entity exists.
     */
    public function exists(string $id): bool;
}

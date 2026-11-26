<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Parallelization\Contract;

/**
 * Stores the locks, that the resource locking of portals is based on.
 */
abstract class ResourceLockStorageContract
{
    /**
     * Locks the given key and throws, when it is already locked.
     */
    abstract public function create(string $key): void;

    /**
     * Returns true, when the given key is locked.
     */
    abstract public function has(string $key): bool;

    /**
     * Releases the lock of the given key.
     */
    abstract public function delete(string $key): void;
}

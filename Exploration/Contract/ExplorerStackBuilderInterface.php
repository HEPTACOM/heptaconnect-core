<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Exploration\Contract;

use Heptacom\HeptaConnect\Portal\Base\Exploration\Contract\ExplorerContract;
use Heptacom\HeptaConnect\Portal\Base\Exploration\Contract\ExplorerStackInterface;

/**
 * Assembles explorers of a portal node, that support the same entity type, into an explorer stack.
 */
interface ExplorerStackBuilderInterface
{
    /**
     * Adds the given explorer, when it supports the entity type of the stack.
     */
    public function push(ExplorerContract $explorer): self;

    /**
     * Adds the source explorer of the portal node for the entity type, unless it is already added.
     */
    public function pushSource(): self;

    /**
     * Adds the remaining explorers of the portal node for the entity type as decorators of the ones added before.
     */
    public function pushDecorators(): self;

    /**
     * Creates an explorer stack of the added explorers, in which the last added explorer is called first.
     */
    public function build(): ExplorerStackInterface;

    /**
     * Returns true, when no explorer has been added.
     */
    public function isEmpty(): bool;
}

<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Reception\Contract;

use Heptacom\HeptaConnect\Portal\Base\Reception\Contract\ReceiverContract;
use Heptacom\HeptaConnect\Portal\Base\Reception\Contract\ReceiverStackInterface;

/**
 * Assembles receivers of a portal node, that support the same entity type, into a receiver stack.
 */
interface ReceiverStackBuilderInterface
{
    /**
     * Adds the given receiver, when it supports the entity type of the stack.
     */
    public function push(ReceiverContract $receiver): self;

    /**
     * Adds the source receiver of the portal node for the entity type, unless it is already added.
     */
    public function pushSource(): self;

    /**
     * Adds the remaining receivers of the portal node for the entity type as decorators of the ones added before.
     */
    public function pushDecorators(): self;

    /**
     * Creates a receiver stack of the added receivers, in which the last added receiver is called first.
     */
    public function build(): ReceiverStackInterface;

    /**
     * Returns true, when no receiver has been added.
     */
    public function isEmpty(): bool;
}

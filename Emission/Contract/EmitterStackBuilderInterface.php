<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Emission\Contract;

use Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitterContract;
use Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitterStackInterface;

/**
 * Assembles emitters of a portal node, that support the same entity type, into an emitter stack.
 */
interface EmitterStackBuilderInterface
{
    /**
     * Adds the given emitter, when it supports the entity type of the stack.
     */
    public function push(EmitterContract $emitter): self;

    /**
     * Adds the source emitter of the portal node for the entity type, unless it is already added.
     */
    public function pushSource(): self;

    /**
     * Adds the remaining emitters of the portal node for the entity type as decorators of the ones added before.
     */
    public function pushDecorators(): self;

    /**
     * Creates an emitter stack of the added emitters, in which the last added emitter is called first.
     */
    public function build(): EmitterStackInterface;

    /**
     * Returns true, when no emitter has been added.
     */
    public function isEmpty(): bool;
}

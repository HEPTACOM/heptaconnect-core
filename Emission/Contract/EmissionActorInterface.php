<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Emission\Contract;

use Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitterStackInterface;

interface EmissionActorInterface
{
    /**
     * Emits the entities of the given external ids by the emitter stack and dispatches reception jobs for them along the reception routes of the portal node.
     *
     * @param string[] $externalIds
     */
    public function performEmission(
        iterable $externalIds,
        EmitterStackInterface $stack,
        EmitContextInterface $context
    ): void;
}

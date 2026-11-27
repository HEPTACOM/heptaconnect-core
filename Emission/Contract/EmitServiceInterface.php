<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Emission\Contract;

use Heptacom\HeptaConnect\Core\Emission\Exception\NoEmitterForPortalNodesException;
use Heptacom\HeptaConnect\Portal\Base\Mapping\TypedMappingComponentCollection;

interface EmitServiceInterface
{
    /**
     * Emits the entities of the given mapping components by the emitter stack of their portal node and entity type.
     * The portal nodes without emitter for the type are reported after the others emitted.
     *
     * @throws NoEmitterForPortalNodesException
     */
    public function emit(TypedMappingComponentCollection $mappingComponents): void;
}

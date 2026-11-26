<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Emission\Contract;

use Heptacom\HeptaConnect\Portal\Base\Mapping\TypedMappingComponentCollection;

interface EmitServiceInterface
{
    /**
     * Emits the entities of the given mapping components by the emitter stack of their portal node and entity type.
     */
    public function emit(TypedMappingComponentCollection $mappingComponents): void;
}

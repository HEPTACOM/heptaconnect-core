<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Reception\Contract;

use Heptacom\HeptaConnect\Dataset\Base\TypedDatasetEntityCollection;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;

interface ReceiveServiceInterface
{
    /**
     * Receives the given entities in the portal node by the receiver stack of their entity type.
     * When the portal node has no receiver for the type, the entities are marked with a
     * `\Heptacom\HeptaConnect\Core\Reception\Support\FailedReceptionAttachable`, like after a failed reception.
     */
    public function receive(TypedDatasetEntityCollection $entities, PortalNodeKeyInterface $portalNodeKey): void;
}

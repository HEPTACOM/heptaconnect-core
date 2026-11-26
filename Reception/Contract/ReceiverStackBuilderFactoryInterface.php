<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Reception\Contract;

use Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;

interface ReceiverStackBuilderFactoryInterface
{
    /**
     * Creates a builder for a receiver stack from the receivers of the portal node, that support the given entity type.
     *
     * @param class-string<DatasetEntityContract> $entityType
     */
    public function createReceiverStackBuilder(
        PortalNodeKeyInterface $portalNodeKey,
        string $entityType
    ): ReceiverStackBuilderInterface;
}

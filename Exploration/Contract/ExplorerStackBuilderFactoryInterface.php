<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Exploration\Contract;

use Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;

interface ExplorerStackBuilderFactoryInterface
{
    /**
     * Creates a builder for an explorer stack from the explorers of the portal node, that support the given entity type.
     *
     * @param class-string<DatasetEntityContract> $entityType
     */
    public function createExplorerStackBuilder(
        PortalNodeKeyInterface $portalNodeKey,
        string $entityType
    ): ExplorerStackBuilderInterface;
}

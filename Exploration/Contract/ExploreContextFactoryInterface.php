<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Exploration\Contract;

use Heptacom\HeptaConnect\Portal\Base\Exploration\Contract\ExploreContextInterface;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;

interface ExploreContextFactoryInterface
{
    /**
     * Creates an explore context for the portal node, which carries its service container and configuration.
     */
    public function factory(PortalNodeKeyInterface $portalNodeKey): ExploreContextInterface;
}

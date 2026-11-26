<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Reception\Contract;

use Heptacom\HeptaConnect\Portal\Base\Reception\Contract\ReceiveContextInterface;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;

interface ReceiveContextFactoryInterface
{
    /**
     * Creates a receive context for the portal node, which carries its service container and configuration.
     */
    public function createContext(PortalNodeKeyInterface $portalNodeKey): ReceiveContextInterface;
}

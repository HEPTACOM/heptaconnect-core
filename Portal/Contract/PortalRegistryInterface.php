<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Portal\Contract;

use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PortalContract;
use Heptacom\HeptaConnect\Portal\Base\Portal\PortalExtensionCollection;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;

/**
 * Provides the portal and the portal extensions of portal nodes.
 */
interface PortalRegistryInterface
{
    /**
     * Returns the instance of the portal of the given portal node.
     */
    public function getPortal(PortalNodeKeyInterface $portalNodeKey): PortalContract;

    /**
     * Returns the portal extensions, that support the portal of the given portal node and are active for it.
     */
    public function getPortalExtensions(PortalNodeKeyInterface $portalNodeKey): PortalExtensionCollection;
}

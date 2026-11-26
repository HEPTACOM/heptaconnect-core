<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Web\Http\Contract;

use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandleContextInterface;

interface HttpHandleContextFactoryInterface
{
    /**
     * Creates an HTTP handle context for the portal node, which carries its service container and configuration.
     */
    public function createContext(PortalNodeKeyInterface $portalNodeKey): HttpHandleContextInterface;
}

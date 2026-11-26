<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Web\Http\Contract;

use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;

interface HttpHandlerStackBuilderFactoryInterface
{
    /**
     * Creates a builder for an HTTP handler stack from the HTTP handlers of the portal node for the given path.
     */
    public function createHttpHandlerStackBuilder(
        PortalNodeKeyInterface $portalNodeKey,
        string $path
    ): HttpHandlerStackBuilderInterface;
}

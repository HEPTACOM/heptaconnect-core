<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\StatusReporting\Contract;

use Heptacom\HeptaConnect\Portal\Base\StatusReporting\Contract\StatusReportingContextInterface;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;

interface StatusReportingContextFactoryInterface
{
    /**
     * Creates a status reporting context for the portal node, which carries its service container and configuration.
     */
    public function factory(PortalNodeKeyInterface $portalNodeKey): StatusReportingContextInterface;
}

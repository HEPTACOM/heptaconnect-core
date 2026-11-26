<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\StatusReporting\Contract;

use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;

interface StatusReportingServiceInterface
{
    /**
     * Runs the status reporters of the portal node for the given topic, or for all topics when none is given, and returns the reports by topic.
     */
    public function report(PortalNodeKeyInterface $portalNodeKey, ?string $topic): array;
}

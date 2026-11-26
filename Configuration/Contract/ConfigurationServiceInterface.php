<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Configuration\Contract;

use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;

/**
 * Reads and writes portal node configurations, which are validated by the configuration template of the portal and its extensions.
 */
interface ConfigurationServiceInterface
{
    /**
     * Returns the configuration of the portal node, read through the configuration processors and resolved by the configuration template of its portal and portal extensions.
     */
    public function getPortalNodeConfiguration(PortalNodeKeyInterface $portalNodeKey): ?array;

    /**
     * Merges the given configuration into the stored one of the portal node and writes it through the configuration processors.
     * A null value removes its key, and a null configuration clears all of it.
     */
    public function setPortalNodeConfiguration(PortalNodeKeyInterface $portalNodeKey, ?array $configuration): void;
}

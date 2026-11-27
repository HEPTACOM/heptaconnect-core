<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Exploration\Contract;

use Heptacom\HeptaConnect\Core\Exploration\Exception\NoExplorerForEntityTypesException;
use Heptacom\HeptaConnect\Core\Exploration\Exception\PortalNodeNotFoundException;
use Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;

/**
 * Starts the exploration of portal nodes, either right away or by dispatching jobs.
 */
interface ExploreServiceInterface
{
    /**
     * Explores the given entity types, or every type the portal node has explorers for when none are given, in the portal
     * node right away. The types it has no explorer for are reported after the others are explored.
     *
     * @psalm-param array<array-key, class-string<DatasetEntityContract>>|null $dataTypes
     *
     * @throws PortalNodeNotFoundException
     * @throws NoExplorerForEntityTypesException
     */
    public function explore(PortalNodeKeyInterface $portalNodeKey, ?array $dataTypes = null): void;

    /**
     * Dispatches an exploration job for each of the given entity types the portal node has explorers for (other types are
     * skipped), or for every type it has explorers for when none are given.
     *
     * @psalm-param array<array-key, class-string<DatasetEntityContract>>|null $dataTypes
     *
     * @throws PortalNodeNotFoundException
     */
    public function dispatchExploreJob(PortalNodeKeyInterface $portalNodeKey, ?array $dataTypes = null): void;
}

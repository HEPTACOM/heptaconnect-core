<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Exploration\Exception;

use Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;

/**
 * Reports the entity types a portal node could not explore, as it has no explorer for them.
 */
final class NoExplorerForEntityTypesException extends \RuntimeException
{
    private PortalNodeKeyInterface $portalNodeKey;

    /**
     * @var array<int, class-string<DatasetEntityContract>>
     */
    private array $entityTypes;

    /**
     * @param array<int, class-string<DatasetEntityContract>> $entityTypes
     */
    public function __construct(PortalNodeKeyInterface $portalNodeKey, array $entityTypes, int $code, ?\Throwable $previous = null)
    {
        parent::__construct('The portal node has no explorer for the entity types ' . \implode(', ', $entityTypes), $code, $previous);
        $this->portalNodeKey = $portalNodeKey;
        $this->entityTypes = $entityTypes;
    }

    public function getPortalNodeKey(): PortalNodeKeyInterface
    {
        return $this->portalNodeKey;
    }

    /**
     * @return array<int, class-string<DatasetEntityContract>>
     */
    public function getEntityTypes(): array
    {
        return $this->entityTypes;
    }
}

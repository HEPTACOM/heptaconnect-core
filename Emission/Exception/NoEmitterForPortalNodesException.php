<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Emission\Exception;

use Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;

/**
 * Reports the portal nodes that could not emit an entity type, as they have no emitter for it.
 */
final class NoEmitterForPortalNodesException extends \RuntimeException
{
    /**
     * @var class-string<DatasetEntityContract>
     */
    private string $entityType;

    /**
     * @var array<int, PortalNodeKeyInterface>
     */
    private array $portalNodeKeys;

    /**
     * @param class-string<DatasetEntityContract> $entityType
     * @param array<int, PortalNodeKeyInterface>  $portalNodeKeys
     */
    public function __construct(string $entityType, array $portalNodeKeys, int $code, ?\Throwable $previous = null)
    {
        parent::__construct(\sprintf('%d portal nodes have no emitter for the entity type %s', \count($portalNodeKeys), $entityType), $code, $previous);
        $this->entityType = $entityType;
        $this->portalNodeKeys = $portalNodeKeys;
    }

    /**
     * @return class-string<DatasetEntityContract>
     */
    public function getEntityType(): string
    {
        return $this->entityType;
    }

    /**
     * @return array<int, PortalNodeKeyInterface>
     */
    public function getPortalNodeKeys(): array
    {
        return $this->portalNodeKeys;
    }
}

<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Job\Contract;

use Heptacom\HeptaConnect\Portal\Base\Mapping\Contract\MappingComponentStructContract;

/**
 * Describes a job, that is dispatched to be stored and processed later, e.g. an emission, exploration or reception.
 */
abstract class JobContract
{
    /**
     * Returns the portal node, entity type and external id the job is about.
     */
    abstract public function getMappingComponent(): MappingComponentStructContract;

    /**
     * Returns additional data needed to process the job, or null when there is none.
     */
    public function getPayload(): ?array
    {
        return null;
    }

    /**
     * Returns the type of the job, which is its class name by default.
     */
    public function getType(): string
    {
        return static::class;
    }
}

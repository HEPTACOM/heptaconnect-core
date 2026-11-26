<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Job\Contract;

use Heptacom\HeptaConnect\Core\Job\JobDataCollection;

interface ExplorationHandlerInterface
{
    /**
     * Explores the entity types of the given exploration jobs in their portal nodes and marks the jobs as started, finished or failed.
     */
    public function triggerExplorations(JobDataCollection $jobs): void;
}

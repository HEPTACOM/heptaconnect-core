<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Job\Contract;

use Heptacom\HeptaConnect\Core\Job\JobDataCollection;

interface ExplorationHandlerInterface
{
    /**
     * Explores the entity types of the given exploration jobs in their portal nodes and marks the jobs as started, finished or failed.
     * Jobs the storage reports as already started, e.g. when their message is delivered again after their process stopped, are run again, and their keys are logged.
     */
    public function triggerExplorations(JobDataCollection $jobs): void;
}

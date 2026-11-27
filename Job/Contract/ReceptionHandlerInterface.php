<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Job\Contract;

use Heptacom\HeptaConnect\Core\Job\Exception\ReceptionJobHandlingException;
use Heptacom\HeptaConnect\Core\Job\JobDataCollection;

interface ReceptionHandlerInterface
{
    /**
     * Receives the entities of the given reception jobs in the target portal nodes of their routes and marks the jobs it
     * processes as started and then finished or failed. Jobs that cannot be prepared are logged and skipped, and the jobs of
     * an entity that another process receives at the same time are failed.
     * Jobs the storage reports as already started, e.g. when their message is delivered again after their process stopped, are run again, and their keys are logged.
     *
     * @throws ReceptionJobHandlingException
     */
    public function triggerReception(JobDataCollection $jobs): void;
}

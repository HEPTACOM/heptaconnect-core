<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Job\Contract;

use Heptacom\HeptaConnect\Core\Job\Exception\ReceptionJobHandlingException;
use Heptacom\HeptaConnect\Core\Job\JobDataCollection;

interface ReceptionHandlerInterface
{
    /**
     * Receives the entities of the given reception jobs in the target portal nodes of their routes and marks the jobs it
     * processes as started and then finished or failed. Jobs that cannot be prepared are logged and skipped, and job groups
     * locked by another process are skipped.
     *
     * @throws ReceptionJobHandlingException
     */
    public function triggerReception(JobDataCollection $jobs): void;
}

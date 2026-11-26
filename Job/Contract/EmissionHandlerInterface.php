<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Job\Contract;

use Heptacom\HeptaConnect\Core\Job\JobDataCollection;

interface EmissionHandlerInterface
{
    /**
     * Emits the entities of the given emission jobs and marks the jobs as started, finished or failed.
     */
    public function triggerEmission(JobDataCollection $jobs): void;
}

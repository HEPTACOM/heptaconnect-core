<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Job\Contract;

use Heptacom\HeptaConnect\Core\Job\JobDataCollection;

abstract class DelegatingJobActorContract
{
    /**
     * Passes the given jobs on to the handler of their job type.
     */
    abstract public function performJobs(string $type, JobDataCollection $jobs): void;
}

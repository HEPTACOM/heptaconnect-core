<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Job\Handler;

use Heptacom\HeptaConnect\Core\Exploration\Contract\ExploreServiceInterface;
use Heptacom\HeptaConnect\Core\Exploration\Exception\NoExplorerForEntityTypesException;
use Heptacom\HeptaConnect\Core\Job\Contract\ExplorationHandlerInterface;
use Heptacom\HeptaConnect\Core\Job\JobDataCollection;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Fail\JobFailPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Finish\JobFinishPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Start\JobStartPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Start\JobStartResult;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\Job\JobFailActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\Job\JobFinishActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\Job\JobStartActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\StorageKeyGeneratorContract;
use Heptacom\HeptaConnect\Storage\Base\JobKeyCollection;
use Psr\Log\LoggerInterface;

final class ExplorationHandler implements ExplorationHandlerInterface
{
    private ExploreServiceInterface $exploreService;

    private StorageKeyGeneratorContract $storageKeyGenerator;

    private JobStartActionInterface $jobStartAction;

    private JobFinishActionInterface $jobFinishAction;

    private JobFailActionInterface $jobFailAction;

    private LoggerInterface $logger;

    public function __construct(
        ExploreServiceInterface $exploreService,
        StorageKeyGeneratorContract $storageKeyGenerator,
        JobStartActionInterface $jobStartAction,
        JobFinishActionInterface $jobFinishAction,
        JobFailActionInterface $jobFailAction,
        LoggerInterface $logger
    ) {
        $this->exploreService = $exploreService;
        $this->storageKeyGenerator = $storageKeyGenerator;
        $this->jobStartAction = $jobStartAction;
        $this->jobFinishAction = $jobFinishAction;
        $this->jobFailAction = $jobFailAction;
        $this->logger = $logger;
    }

    public function triggerExplorations(JobDataCollection $jobs): void
    {
        $keys = [];
        $types = [];
        $jobKeys = [];

        foreach ($jobs as $job) {
            $mapping = $job->getMappingComponent();
            $key = $this->storageKeyGenerator->serialize($mapping->getPortalNodeKey());

            $keys[$key] = $mapping->getPortalNodeKey();
            $types[$key][] = $mapping->getEntityType();
            $jobKeys[$key][] = $job->getJobKey();
        }

        foreach ($keys as $key => $portalNodeKey) {
            $type = $types[$key];
            $portalNodeJobKeys = new JobKeyCollection($jobKeys[$key]);

            $this->logAlreadyStartedJobs($this->jobStartAction->start(new JobStartPayload(
                $portalNodeJobKeys,
                new \DateTimeImmutable(),
                null
            )));

            try {
                $this->exploreService->explore(
                    $portalNodeKey,
                    $type
                );
            } catch (NoExplorerForEntityTypesException $exception) {
                // the other types were explored, so only the jobs of the types without explorer fail
                $unexploredJobKeys = new JobKeyCollection();
                $exploredJobKeys = new JobKeyCollection();

                foreach ($type as $index => $entityType) {
                    if (\in_array($entityType, $exception->getEntityTypes(), true)) {
                        $unexploredJobKeys->push([$jobKeys[$key][$index]]);
                    } else {
                        $exploredJobKeys->push([$jobKeys[$key][$index]]);
                    }
                }

                $this->failJobs($unexploredJobKeys, $exception);

                if (!$exploredJobKeys->isEmpty()) {
                    $this->jobFinishAction->finish(new JobFinishPayload($exploredJobKeys, new \DateTimeImmutable(), null));
                }

                continue;
            } catch (\Throwable $exception) {
                $this->failJobs($portalNodeJobKeys, $exception);

                continue;
            }

            $this->jobFinishAction->finish(new JobFinishPayload(
                $portalNodeJobKeys,
                new \DateTimeImmutable(),
                null
            ));
        }
    }

    private function failJobs(JobKeyCollection $jobKeys, \Throwable $exception): void
    {
        $this->logger->error($exception->getMessage(), [
            'code' => 1686752879,
            'jobKeys' => $jobKeys->asArray(),
        ]);

        $this->jobFailAction->fail(new JobFailPayload(
            $jobKeys,
            new \DateTimeImmutable(),
            $exception->getMessage() . \PHP_EOL . 'Code: ' . $exception->getCode()
        ));
    }

    /**
     * Jobs the storage reports as already started are run again, as their former run may have stopped with its process,
     * e.g. when their message is delivered again; their keys are logged, so a double run can be traced.
     */
    private function logAlreadyStartedJobs(JobStartResult $startResult): void
    {
        $alreadyStartedJobKeys = $startResult->getSkippedJobs();

        if ($alreadyStartedJobKeys->isEmpty()) {
            return;
        }

        $this->logger->notice('Jobs that are already started are run again', [
            'code' => 1795775833,
            'jobKeys' => $alreadyStartedJobKeys->asArray(),
        ]);
    }
}

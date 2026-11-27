<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Job\Handler;

use Heptacom\HeptaConnect\Core\Emission\Contract\EmitServiceInterface;
use Heptacom\HeptaConnect\Core\Emission\Exception\NoEmitterForPortalNodesException;
use Heptacom\HeptaConnect\Core\Job\Contract\EmissionHandlerInterface;
use Heptacom\HeptaConnect\Core\Job\JobDataCollection;
use Heptacom\HeptaConnect\Portal\Base\Mapping\TypedMappingComponentCollection;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Fail\JobFailPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Finish\JobFinishPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Start\JobStartPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Start\JobStartResult;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\Job\JobFailActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\Job\JobFinishActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\Job\JobStartActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\JobKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\JobKeyCollection;
use Psr\Log\LoggerInterface;

final class EmissionHandler implements EmissionHandlerInterface
{
    private EmitServiceInterface $emitService;

    private JobStartActionInterface $jobStartAction;

    private JobFinishActionInterface $jobFinishAction;

    private JobFailActionInterface $jobFailAction;

    private LoggerInterface $logger;

    public function __construct(
        EmitServiceInterface $emitService,
        JobStartActionInterface $jobStartAction,
        JobFinishActionInterface $jobFinishAction,
        JobFailActionInterface $jobFailAction,
        LoggerInterface $logger
    ) {
        $this->emitService = $emitService;
        $this->jobStartAction = $jobStartAction;
        $this->jobFinishAction = $jobFinishAction;
        $this->jobFailAction = $jobFailAction;
        $this->logger = $logger;
    }

    public function triggerEmission(JobDataCollection $jobs): void
    {
        $emissions = [];
        /** @var JobKeyInterface[][] $processed */
        $processed = [];

        foreach ($jobs as $job) {
            $emissions[$job->getMappingComponent()->getEntityType()][] = $job->getMappingComponent();
            $processed[$job->getMappingComponent()->getEntityType()][] = $job->getJobKey();
        }

        foreach ($emissions as $dataType => $emission) {
            $emissionChunks = \array_chunk($emission, 10);
            $processedChunks = \array_chunk($processed[$dataType], 10);

            foreach ($emissionChunks as $chunkKey => $emissionChunk) {
                $jobKeys = new JobKeyCollection($processedChunks[$chunkKey] ?? []);

                $this->logAlreadyStartedJobs($this->jobStartAction->start(new JobStartPayload(
                    $jobKeys,
                    new \DateTimeImmutable(),
                    null
                )));

                try {
                    $this->emitService->emit(new TypedMappingComponentCollection(
                        $dataType,
                        $emissionChunk
                    ));
                } catch (NoEmitterForPortalNodesException $exception) {
                    // the other portal nodes emitted, so only the jobs of the portal nodes without emitter fail
                    $unemittedJobKeys = new JobKeyCollection();
                    $emittedJobKeys = new JobKeyCollection();

                    foreach ($emissionChunk as $index => $mapping) {
                        $hasNoEmitter = \array_filter(
                            $exception->getPortalNodeKeys(),
                            static fn (PortalNodeKeyInterface $portalNodeKey): bool => $portalNodeKey->equals($mapping->getPortalNodeKey())
                        ) !== [];

                        if ($hasNoEmitter) {
                            $unemittedJobKeys->push([$processedChunks[$chunkKey][$index]]);
                        } else {
                            $emittedJobKeys->push([$processedChunks[$chunkKey][$index]]);
                        }
                    }

                    $this->failJobs($unemittedJobKeys, $exception);

                    if (!$emittedJobKeys->isEmpty()) {
                        $this->jobFinishAction->finish(new JobFinishPayload($emittedJobKeys, new \DateTimeImmutable(), null));
                    }

                    continue;
                } catch (\Throwable $exception) {
                    $this->failJobs($jobKeys, $exception);

                    continue;
                }

                $this->jobFinishAction->finish(new JobFinishPayload(
                    $jobKeys,
                    new \DateTimeImmutable(),
                    null
                ));
            }
        }
    }

    private function failJobs(JobKeyCollection $jobKeys, \Throwable $exception): void
    {
        $this->logger->error($exception->getMessage(), [
            'code' => 1686752874,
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
            'code' => 1795775834,
            'jobKeys' => $alreadyStartedJobKeys->asArray(),
        ]);
    }
}

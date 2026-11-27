<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Job\Handler;

use Heptacom\HeptaConnect\Core\Emission\Contract\EmitServiceInterface;
use Heptacom\HeptaConnect\Core\Emission\Exception\NoEmitterForPortalNodesException;
use Heptacom\HeptaConnect\Core\Job\Contract\EmissionHandlerInterface;
use Heptacom\HeptaConnect\Core\Job\JobDataCollection;
use Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract;
use Heptacom\HeptaConnect\Portal\Base\Mapping\Contract\MappingComponentStructContract;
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
                $chunkJobKeys = $processedChunks[$chunkKey] ?? [];

                try {
                    $this->emitChunk($dataType, $emissionChunk, $chunkJobKeys);
                } catch (\Throwable $exception) {
                    $this->logUnhandledJobs(new JobKeyCollection($chunkJobKeys), $exception);
                }
            }
        }
    }

    /**
     * @param class-string<DatasetEntityContract>        $dataType
     * @param array<int, MappingComponentStructContract> $emissionChunk
     * @param array<int, JobKeyInterface>                $chunkJobKeys
     */
    private function emitChunk(string $dataType, array $emissionChunk, array $chunkJobKeys): void
    {
        $jobKeys = new JobKeyCollection($chunkJobKeys);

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
                    $unemittedJobKeys->push([$chunkJobKeys[$index]]);
                } else {
                    $emittedJobKeys->push([$chunkJobKeys[$index]]);
                }
            }

            $this->failJobs($unemittedJobKeys, $exception);

            if (!$emittedJobKeys->isEmpty()) {
                $this->jobFinishAction->finish(new JobFinishPayload($emittedJobKeys, new \DateTimeImmutable(), null));
            }

            return;
        } catch (\Throwable $exception) {
            $this->failJobs($jobKeys, $exception);

            return;
        }

        $this->jobFinishAction->finish(new JobFinishPayload(
            $jobKeys,
            new \DateTimeImmutable(),
            null
        ));
    }

    private function failJobs(JobKeyCollection $jobKeys, \Throwable $exception): void
    {
        // failed first, so a failing logger can not leave them started
        $this->jobFailAction->fail(new JobFailPayload(
            $jobKeys,
            new \DateTimeImmutable(),
            $exception->getMessage() . \PHP_EOL . 'Code: ' . $exception->getCode()
        ));

        $this->logger->error($exception->getMessage(), [
            'code' => 1686752874,
            'jobKeys' => $jobKeys->asArray(),
        ]);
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

    /**
     * Logs jobs whose handling stopped, e.g. as the storage or the logger failed, so the next jobs of the batch are handled.
     * They may stay started, as marking them may be what failed.
     */
    private function logUnhandledJobs(JobKeyCollection $jobKeys, \Throwable $exception): void
    {
        try {
            $this->logger->error('Handling of the jobs stopped, so they may stay started: ' . $exception->getMessage(), [
                'code' => 1795776020,
                'jobKeys' => $jobKeys->asArray(),
                'exception' => $exception,
            ]);
        } catch (\Throwable $loggerException) {
            // the logger failed as well, and the next jobs of the batch are still to be handled
        }
    }
}

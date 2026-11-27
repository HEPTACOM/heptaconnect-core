<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Job\Handler;

use Heptacom\HeptaConnect\Core\Job\Contract\ReceptionHandlerInterface;
use Heptacom\HeptaConnect\Core\Job\Exception\ReceptionJobHandlingException;
use Heptacom\HeptaConnect\Core\Job\JobDataCollection;
use Heptacom\HeptaConnect\Core\Job\Type\Reception;
use Heptacom\HeptaConnect\Core\Reception\Contract\ReceiveServiceInterface;
use Heptacom\HeptaConnect\Core\Reception\Support\FailedReceptionAttachable;
use Heptacom\HeptaConnect\Dataset\Base\Contract\DatasetEntityContract;
use Heptacom\HeptaConnect\Dataset\Base\DatasetEntityCollection;
use Heptacom\HeptaConnect\Dataset\Base\TypedDatasetEntityCollection;
use Heptacom\HeptaConnect\Portal\Base\StorageKey\Contract\PortalNodeKeyInterface;
use Heptacom\HeptaConnect\Portal\Base\Support\Contract\DeepObjectIteratorContract;
use Heptacom\HeptaConnect\Storage\Base\Action\Identity\Map\IdentityMapPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Identity\Reflect\IdentityReflectPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Fail\JobFailPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Finish\JobFinishPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Start\JobStartPayload;
use Heptacom\HeptaConnect\Storage\Base\Action\Job\Start\JobStartResult;
use Heptacom\HeptaConnect\Storage\Base\Action\Route\Get\RouteGetCriteria;
use Heptacom\HeptaConnect\Storage\Base\Action\Route\Get\RouteGetResult;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\Identity\IdentityMapActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\Identity\IdentityReflectActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\Job\JobFailActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\Job\JobFinishActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\Job\JobStartActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\Action\Route\RouteGetActionInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\JobKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\RouteKeyInterface;
use Heptacom\HeptaConnect\Storage\Base\Contract\StorageKeyGeneratorContract;
use Heptacom\HeptaConnect\Storage\Base\Enum\RouteCapability;
use Heptacom\HeptaConnect\Storage\Base\Exception\UnsupportedStorageKeyException;
use Heptacom\HeptaConnect\Storage\Base\JobKeyCollection;
use Heptacom\HeptaConnect\Storage\Base\RouteKeyCollection;
use Psr\Log\LoggerInterface;
use Symfony\Component\Lock\LockFactory;

final class ReceptionHandler implements ReceptionHandlerInterface
{
    private LockFactory $lockFactory;

    private StorageKeyGeneratorContract $storageKeyGenerator;

    private ReceiveServiceInterface $receiveService;

    private DeepObjectIteratorContract $objectIterator;

    private RouteGetActionInterface $routeGetAction;

    private LoggerInterface $logger;

    private JobStartActionInterface $jobStartAction;

    private JobFinishActionInterface $jobFinishAction;

    private IdentityMapActionInterface $identityMapAction;

    private IdentityReflectActionInterface $identityReflectAction;

    private JobFailActionInterface $jobFailAction;

    public function __construct(
        LockFactory $lockFactory,
        StorageKeyGeneratorContract $storageKeyGenerator,
        ReceiveServiceInterface $receiveService,
        DeepObjectIteratorContract $objectIterator,
        RouteGetActionInterface $routeGetAction,
        LoggerInterface $logger,
        JobStartActionInterface $jobStartAction,
        JobFinishActionInterface $jobFinishAction,
        IdentityMapActionInterface $identityMapAction,
        IdentityReflectActionInterface $identityReflectAction,
        JobFailActionInterface $jobFailAction
    ) {
        $this->lockFactory = $lockFactory;
        $this->storageKeyGenerator = $storageKeyGenerator;
        $this->receiveService = $receiveService;
        $this->objectIterator = $objectIterator;
        $this->routeGetAction = $routeGetAction;
        $this->logger = $logger;
        $this->jobStartAction = $jobStartAction;
        $this->jobFinishAction = $jobFinishAction;
        $this->identityMapAction = $identityMapAction;
        $this->identityReflectAction = $identityReflectAction;
        $this->jobFailAction = $jobFailAction;
    }

    public function triggerReception(JobDataCollection $jobs): void
    {
        $receptions = [];
        $routeKeys = new RouteKeyCollection(\iterable_map(
            $jobs->column('getPayload'),
            static fn (?array $p): ?RouteKeyInterface => $p[Reception::ROUTE_KEY] ?? null
        ));

        $uniqueRouteKeys = new RouteKeyCollection();

        /** @var RouteKeyInterface $routeKey */
        foreach ($routeKeys as $routeKey) {
            /** @var RouteKeyInterface $uniqueRouteKey */
            foreach ($uniqueRouteKeys as $uniqueRouteKey) {
                if ($routeKey->equals($uniqueRouteKey)) {
                    continue 2;
                }
            }

            $uniqueRouteKeys->push([$routeKey]);
        }

        $routeDatas = $this->routeGetAction->get(new RouteGetCriteria($uniqueRouteKeys));
        /** @var RouteGetResult[] $routes */
        $routes = [];

        foreach ($routeDatas as $routeData) {
            $routes[$this->storageKeyGenerator->serialize($routeData->getRouteKey())] = $routeData;
        }

        foreach ($jobs as $job) {
            try {
                $routeKey = $job->getPayload()[Reception::ROUTE_KEY] ?? null;

                if (!$routeKey instanceof RouteKeyInterface) {
                    throw new ReceptionJobHandlingException($job, 1636503503);
                }

                $entity = $job->getPayload()[Reception::ENTITY] ?? null;

                if (!$entity instanceof DatasetEntityContract) {
                    throw new ReceptionJobHandlingException($job, 1636503504);
                }

                $route = $routes[$this->storageKeyGenerator->serialize($routeKey)] ?? null;

                if (!$route instanceof RouteGetResult) {
                    throw new ReceptionJobHandlingException($job, 1636503505);
                }

                if (!\in_array(RouteCapability::RECEPTION, $route->getCapabilities(), true)) {
                    throw new ReceptionJobHandlingException($job, 1636503506);
                }

                if ($route->getEntityType() !== \get_class($entity)) {
                    throw new ReceptionJobHandlingException($job, 1636503507);
                }

                $externalId = $job->getMappingComponent()->getExternalId();

                if ($externalId !== $entity->getPrimaryKey()) {
                    throw new ReceptionJobHandlingException($job, 1636503508);
                }

                $targetPortal = $this->storageKeyGenerator->serialize($route->getTargetPortalNodeKey()->withoutAlias());
                $sourcePortal = $this->storageKeyGenerator->serialize($route->getSourcePortalNodeKey()->withoutAlias());
            } catch (ReceptionJobHandlingException|UnsupportedStorageKeyException $throwable) {
                $this->logger->critical('Reception job preparation failed', [
                    'code' => $throwable->getCode(),
                    'exception' => $throwable,
                ]);

                continue;
            }

            $receptions[$route->getEntityType()][$targetPortal][$sourcePortal][$externalId]['mapping'] = $job->getMappingComponent();
            $receptions[$route->getEntityType()][$targetPortal][$sourcePortal][$externalId]['jobs'][] = [
                'entity' => $entity,
                'jobKey' => $job->getJobKey(),
            ];
        }

        $lockedReceptions = [];
        $locks = [];

        try {
            foreach ($receptions as $dataType => $portaledEntities) {
                foreach ($portaledEntities as $targetPortalKey => $sourcePortaledEntities) {
                    foreach ($sourcePortaledEntities as $sourcePortalKey => $entities) {
                        foreach ($entities as $externalId => $entityGroup) {
                            $lock = $this->lockFactory->createLock('ca9137ba5ec646078043b96030a00e70_' . \md5(\implode('_', [
                                $sourcePortalKey,
                                $targetPortalKey,
                                $dataType,
                                $externalId,
                            ])));

                            if (!$lock->acquire()) {
                                $lockedJobKeys = new JobKeyCollection(\array_column($entityGroup['jobs'], 'jobKey'));

                                try {
                                    $this->failLockedJobs($lockedJobKeys);
                                } catch (\Throwable $exception) {
                                    $this->logUnhandledJobs($lockedJobKeys, $exception);
                                }

                                continue;
                            }

                            $locks[] = $lock;
                            $lockedReceptions[$dataType][$targetPortalKey][$sourcePortalKey][$externalId] = $entityGroup;
                        }
                    }
                }
            }

            foreach ($lockedReceptions as $dataType => $portaledEntities) {
                foreach ($portaledEntities as $targetPortalKey => $sourcePortaledEntities) {
                    foreach ($sourcePortaledEntities as $sourcePortalKey => $entityGroups) {
                        $sourcePortalNodeKey = $this->storageKeyGenerator->deserialize($sourcePortalKey);

                        if (!$sourcePortalNodeKey instanceof PortalNodeKeyInterface) {
                            continue;
                        }

                        $targetPortalNodeKey = $this->storageKeyGenerator->deserialize($targetPortalKey);

                        if (!$targetPortalNodeKey instanceof PortalNodeKeyInterface) {
                            continue;
                        }

                        $jobs = \array_merge([], ...\array_column($entityGroups, 'jobs'));

                        try {
                            $this->receiveGroup($dataType, $sourcePortalNodeKey, $targetPortalNodeKey, $jobs);
                        } catch (\Throwable $exception) {
                            $this->logUnhandledJobs(new JobKeyCollection(\array_column($jobs, 'jobKey')), $exception);
                        }
                    }
                }
            }
        } finally {
            foreach ($locks as $lock) {
                if ($lock->isAcquired()) {
                    $lock->release();
                }
            }
        }
    }

    /**
     * Maps, reflects, starts, receives and concludes the jobs of one entity type from one source to one target.
     *
     * @param class-string<DatasetEntityContract>                                  $dataType
     * @param array<array{entity: DatasetEntityContract, jobKey: JobKeyInterface}> $jobs
     */
    private function receiveGroup(
        string $dataType,
        PortalNodeKeyInterface $sourcePortalNodeKey,
        PortalNodeKeyInterface $targetPortalNodeKey,
        array $jobs
    ): void {
        /** @var DatasetEntityContract[] $rawEntities */
        $rawEntities = \array_column($jobs, 'entity');
        $jobKeys = new JobKeyCollection(\array_column($jobs, 'jobKey'));

        /** @var array<DatasetEntityContract|object> $allEntities */
        $allEntities = $this->objectIterator->iterate($rawEntities);
        /* @phpstan-ignore-next-line intended array of objects as collection will filter unwanted values */
        $filteredEntityObjects = new DatasetEntityCollection($allEntities);
        // TODO inspect memory raise - probably fixed by new storage
        $mappedEntities = $this->identityMapAction
            ->map(new IdentityMapPayload($sourcePortalNodeKey, $filteredEntityObjects))
            ->getMappedDatasetEntityCollection();
        $this->identityReflectAction->reflect(new IdentityReflectPayload($targetPortalNodeKey, $mappedEntities));

        $this->logAlreadyStartedJobs($this->jobStartAction->start(new JobStartPayload(
            $jobKeys,
            new \DateTimeImmutable(),
            null
        )));

        try {
            $this->receiveService->receive(
                new TypedDatasetEntityCollection($dataType, $rawEntities),
                $targetPortalNodeKey
            );
        } catch (\Throwable $exception) {
            // failed first, so a failing logger can not leave them started
            $this->jobFailAction->fail(new JobFailPayload(
                $jobKeys,
                new \DateTimeImmutable(),
                self::getFailMessage($exception->getMessage(), $exception->getCode())
            ));

            $this->logger->error($exception->getMessage(), [
                'code' => 1686752889,
                'jobKeys' => $jobKeys->asArray(),
            ]);

            return;
        }

        $this->concludeJobs($jobs);
    }

    private function failLockedJobs(JobKeyCollection $lockedJobKeys): void
    {
        $this->jobFailAction->fail(new JobFailPayload(
            $lockedJobKeys,
            new \DateTimeImmutable(),
            'Another process receives the same entity at the same time'
        ));

        $this->logger->error('Reception job failed, as another process receives the same entity', [
            'code' => 1795722768,
            'jobKeys' => $lockedJobKeys->asArray(),
        ]);
    }

    /**
     * Fails the jobs whose entity the reception marked as failed, one call per distinct message and code, and finishes the others.
     *
     * @param array<array{entity: DatasetEntityContract, jobKey: JobKeyInterface}> $jobs
     */
    private function concludeJobs(array $jobs): void
    {
        $concludedAt = new \DateTimeImmutable();
        $finishedJobKeys = new JobKeyCollection();
        /** @var array<array-key, array{message: string, jobKeys: JobKeyInterface[]}> $failures */
        $failures = [];

        foreach ($jobs as $job) {
            $failure = $job['entity']->getAttachment(FailedReceptionAttachable::class);

            if (!$failure instanceof FailedReceptionAttachable) {
                $finishedJobKeys->push([$job['jobKey']]);

                continue;
            }

            $message = self::getFailMessage($failure->getMessage(), $failure->getCode());
            $failures[$message]['message'] = $message;
            $failures[$message]['jobKeys'][] = $job['jobKey'];
        }

        foreach ($failures as $failure) {
            $this->jobFailAction->fail(new JobFailPayload(new JobKeyCollection($failure['jobKeys']), $concludedAt, $failure['message']));
        }

        if (!$finishedJobKeys->isEmpty()) {
            $this->jobFinishAction->finish(new JobFinishPayload($finishedJobKeys, $concludedAt, null));
        }
    }

    /**
     * @param int|string $code
     */
    private static function getFailMessage(string $message, $code): string
    {
        return $message . \PHP_EOL . 'Code: ' . $code;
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
            'code' => 1795775835,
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
                'code' => 1795776021,
                'jobKeys' => $jobKeys->asArray(),
                'exception' => $exception,
            ]);
        } catch (\Throwable $loggerException) {
            // the logger failed as well, and the next jobs of the batch are still to be handled
        }
    }
}

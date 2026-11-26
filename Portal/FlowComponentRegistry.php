<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Portal;

use Heptacom\HeptaConnect\Portal\Base\Builder\FlowComponent;
use Heptacom\HeptaConnect\Portal\Base\Emission\Contract\EmitterContract;
use Heptacom\HeptaConnect\Portal\Base\Emission\EmitterCollection;
use Heptacom\HeptaConnect\Portal\Base\Exploration\Contract\ExplorerContract;
use Heptacom\HeptaConnect\Portal\Base\Exploration\ExplorerCollection;
use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PackageContract;
use Heptacom\HeptaConnect\Portal\Base\Portal\Contract\PortalContract;
use Heptacom\HeptaConnect\Portal\Base\Portal\PackageCollection;
use Heptacom\HeptaConnect\Portal\Base\Reception\Contract\ReceiverContract;
use Heptacom\HeptaConnect\Portal\Base\Reception\ReceiverCollection;
use Heptacom\HeptaConnect\Portal\Base\StatusReporting\Contract\StatusReporterContract;
use Heptacom\HeptaConnect\Portal\Base\StatusReporting\StatusReporterCollection;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandlerContract;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\HttpHandlerCollection;

class FlowComponentRegistry
{
    private bool $isLoaded = false;

    private PackageCollection $packages;

    /**
     * @var array<int, ExplorerCollection>
     */
    private array $sourcedExplorers;

    /**
     * @var array<int, EmitterCollection>
     */
    private array $sourcedEmitters;

    /**
     * @var array<int, ReceiverCollection>
     */
    private array $sourcedReceivers;

    /**
     * @var array<int, StatusReporterCollection>
     */
    private array $sourcedStatusReporters;

    /**
     * @var array<int, HttpHandlerCollection>
     */
    private array $sourcedWebHttpHandlers;

    /**
     * @var array<class-string, string[]>
     */
    private array $flowBuilderFiles;

    /**
     * @var array<int, ExplorerContract>
     */
    private array $explorers = [];

    /**
     * @var array<int, EmitterContract>
     */
    private array $emitters = [];

    /**
     * @var array<int, ReceiverContract>
     */
    private array $receivers = [];

    /**
     * @var array<int, StatusReporterContract>
     */
    private array $statusReporters = [];

    /**
     * @var array<int, HttpHandlerContract>
     */
    private array $webHttpHandlers = [];

    /**
     * @param array<int, ExplorerCollection>       $sourcedExplorers
     * @param array<int, EmitterCollection>        $sourcedEmitters
     * @param array<int, ReceiverCollection>       $sourcedReceivers
     * @param array<int, StatusReporterCollection> $sourcedStatusReporters
     * @param array<int, HttpHandlerCollection>    $sourcedWebHttpHandlers
     * @param array<class-string, string[]>        $flowBuilderFiles
     */
    public function __construct(
        PackageCollection $packages,
        array $sourcedExplorers,
        array $sourcedEmitters,
        array $sourcedReceivers,
        array $sourcedStatusReporters,
        array $sourcedWebHttpHandlers,
        array $flowBuilderFiles
    ) {
        $this->packages = $packages;
        $this->sourcedExplorers = $sourcedExplorers;
        $this->sourcedEmitters = $sourcedEmitters;
        $this->sourcedReceivers = $sourcedReceivers;
        $this->sourcedStatusReporters = $sourcedStatusReporters;
        $this->sourcedWebHttpHandlers = $sourcedWebHttpHandlers;
        $this->flowBuilderFiles = $flowBuilderFiles;
    }

    /**
     * @param string|null $source deprecated, will be removed
     */
    public function getExplorers(?string $source = null): ExplorerCollection
    {
        $this->loadSource();

        return new ExplorerCollection($this->explorers);
    }

    /**
     * @param string|null $source deprecated, will be removed
     */
    public function getEmitters(?string $source = null): EmitterCollection
    {
        $this->loadSource();

        return new EmitterCollection($this->emitters);
    }

    /**
     * @param string|null $source deprecated, will be removed
     */
    public function getReceivers(?string $source = null): ReceiverCollection
    {
        $this->loadSource();

        return new ReceiverCollection($this->receivers);
    }

    /**
     * @param string|null $source deprecated, will be removed
     */
    public function getStatusReporters(?string $source = null): StatusReporterCollection
    {
        $this->loadSource();

        return new StatusReporterCollection($this->statusReporters);
    }

    /**
     * @param string|null $source deprecated, will be removed
     */
    public function getWebHttpHandlers(?string $source = null): HttpHandlerCollection
    {
        $this->loadSource();

        return new HttpHandlerCollection($this->webHttpHandlers);
    }

    /**
     * Returns an ordered array of FQCNs for the portal class and all supporting portal extension classes that
     * contribute flow components to the current portal container. The first item will be the FQCN of the portal class.
     * The supporting portal extension FQCNs will be ordered lexicographically.
     *
     * @deprecated Method will be removed. Call the corresponding getter directly without any arguments.
     *
     * @return class-string[]
     */
    public function getOrderedSources(): array
    {
        return [PortalContract::class];
    }

    private function loadSource(): void
    {
        if ($this->isLoaded) {
            return;
        }

        foreach ($this->flowBuilderFiles as $source => $files) {
            if ($files !== []) {
                $flowBuilder = new FlowComponent();

                $flowBuilder->reset();
                $flowBuilder->setDefaultPriority(
                    $this->getSourcePackage($source)->getDefaultFlowComponentPriority()
                );

                foreach ($files as $file) {
                    // prevent access to object context
                    (static function (string $file): void {
                        include $file;
                    })($file);
                }

                foreach ($flowBuilder->buildExplorers() as $priority => $explorer) {
                    ($this->sourcedExplorers[$priority] ??= new ExplorerCollection())->push([$explorer]);
                }

                foreach ($flowBuilder->buildEmitters() as $priority => $emitter) {
                    ($this->sourcedEmitters[$priority] ??= new EmitterCollection())->push([$emitter]);
                }

                foreach ($flowBuilder->buildReceivers() as $priority => $receiver) {
                    ($this->sourcedReceivers[$priority] ??= new ReceiverCollection())->push([$receiver]);
                }

                foreach ($flowBuilder->buildStatusReporters() as $priority => $statusReporter) {
                    ($this->sourcedStatusReporters[$priority] ??= new StatusReporterCollection())->push([$statusReporter]);
                }

                foreach ($flowBuilder->buildHttpHandlers() as $priority => $httpHandler) {
                    ($this->sourcedWebHttpHandlers[$priority] ??= new HttpHandlerCollection())->push([$httpHandler]);
                }
            }
        }

        $this->flowBuilderFiles = [];

        \ksort($this->sourcedExplorers);
        \ksort($this->sourcedEmitters);
        \ksort($this->sourcedReceivers);
        \ksort($this->sourcedStatusReporters);
        \ksort($this->sourcedWebHttpHandlers);

        $this->explorers = \array_merge(...\array_map(
            static fn (ExplorerCollection $explorers) => $explorers->asArray(),
            $this->sourcedExplorers
        ));

        $this->emitters = \array_merge(...\array_map(
            static fn (EmitterCollection $emitters) => $emitters->asArray(),
            $this->sourcedEmitters
        ));

        $this->receivers = \array_merge(...\array_map(
            static fn (ReceiverCollection $receivers) => $receivers->asArray(),
            $this->sourcedReceivers
        ));

        $this->statusReporters = \array_merge(...\array_map(
            static fn (StatusReporterCollection $statusReporters) => $statusReporters->asArray(),
            $this->sourcedStatusReporters
        ));

        $this->webHttpHandlers = \array_merge(...\array_map(
            static fn (HttpHandlerCollection $webHttpHandlers) => $webHttpHandlers->asArray(),
            $this->sourcedWebHttpHandlers
        ));

        $this->isLoaded = true;
    }

    private function getSourcePackage(string $source): PackageContract
    {
        $packages = $this->packages->withoutItems();

        $packages->push($this->packages->filter(
            static fn (PackageContract $package): bool => \is_a($package, $source)
        ));

        $sourcePackage = $packages->first();

        if (!$sourcePackage instanceof PackageContract) {
            throw new \Exception(
                'Unable to find source package "' . $source . '" in built packages.',
                1693695453
            );
        }

        return $sourcePackage;
    }
}

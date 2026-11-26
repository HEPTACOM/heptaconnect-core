<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Component\Composer\Contract;

use Heptacom\HeptaConnect\Core\Component\Composer\PackageConfigurationCollection;

interface PackageConfigurationLoaderInterface
{
    /**
     * Returns the HEPTAconnect configuration of every installed composer package, that has a keyword starting with heptaconnect-.
     */
    public function getPackageConfigurations(): PackageConfigurationCollection;
}

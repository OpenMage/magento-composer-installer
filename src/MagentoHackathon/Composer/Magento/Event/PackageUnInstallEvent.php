<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\Event;

use Composer\EventDispatcher\Event;
use MagentoHackathon\Composer\Magento\InstalledPackage;

/**
 * Class PackageUnInstallEvent
 * @package MagentoHackathon\Composer\Magento\Event
 * @author  Aydin Hassan <aydin@hotmail.co.uk>
 */
class PackageUnInstallEvent extends Event
{
    public function __construct(string $name, protected InstalledPackage $package)
    {
        parent::__construct($name);
    }

    public function getPackage(): InstalledPackage
    {
        return $this->package;
    }

    public function getInstalledFiles(): array
    {
        return $this->package->getInstalledFiles();
    }
}

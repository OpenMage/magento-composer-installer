<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\Event;

use Composer\EventDispatcher\Event;
use Composer\Package\PackageInterface;

/**
 * Class PackageDeployEvent
 * @package MagentoHackathon\Composer\Magento\Event
 * @author  Aydin Hassan <aydin@hotmail.co.uk>
 */
class PackagePreInstallEvent extends Event
{
    public function __construct(string $name, protected PackageInterface $package)
    {
        parent::__construct($name);
    }

    public function getPackage(): PackageInterface
    {
        return $this->package;
    }
}

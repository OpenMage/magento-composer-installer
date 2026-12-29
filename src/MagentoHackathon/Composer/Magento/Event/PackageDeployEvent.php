<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\Event;

use Composer\EventDispatcher\Event;
use MagentoHackathon\Composer\Magento\Deploy\Manager\Entry;

/**
 * Class PackageDeployEvent
 * @package MagentoHackathon\Composer\Magento\Event
 * @author  Aydin Hassan <aydin@hotmail.co.uk>
 * @see PackageDeployEventTest
 */
class PackageDeployEvent extends Event
{
    public function __construct(string $name, protected Entry $deployEntry)
    {
        parent::__construct($name);
    }

    public function getDeployEntry(): Entry
    {
        return $this->deployEntry;
    }
}

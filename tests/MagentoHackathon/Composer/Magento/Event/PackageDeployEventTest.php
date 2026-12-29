<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\Event;

use MagentoHackathon\Composer\Magento\Deploy\Manager\Entry;
use MagentoHackathon\Composer\Magento\Event\PackageDeployEvent;
use PHPUnit\Framework\TestCase;

/**
 * Class PackageDeployEventTest
 * @author Aydin Hassan <aydin@hotmail.co.uk>
 */
final class PackageDeployEventTest extends TestCase
{
    public function testGetters(): void
    {
        $eventName      = 'pre-package-deploy';
        $deployEntry    = new Entry();
        $event          = new PackageDeployEvent($eventName, $deployEntry);

        self::assertSame($eventName, $event->getName());
        self::assertSame($deployEntry, $event->getDeployEntry());
    }
}

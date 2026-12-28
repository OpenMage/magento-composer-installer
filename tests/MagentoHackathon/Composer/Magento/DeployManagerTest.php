<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento;

use MagentoHackathon\Composer\Magento\Deploy\Manager\Entry;
use MagentoHackathon\Composer\Magento\Deploystrategy\None;
use PHPUnit\Framework\TestCase;

/**
 * Class DeployManagerTest
 * @package MagentoHackathon\Composer\Magento
 * @author  Aydin Hassan <aydin@hotmail.co.uk>
 */
final class DeployManagerTest extends TestCase
{
    private \MagentoHackathon\Composer\Magento\DeployManager $deployManager;

    /**
     * @var \PHPUnit\Framework\MockObject\MockObject&\MagentoHackathon\Composer\Magento\Event\EventManager
     */
    private \PHPUnit\Framework\MockObject\MockObject $eventManager;

    protected function setUp(): void
    {
        $this->eventManager = $this->createMock(\MagentoHackathon\Composer\Magento\Event\EventManager::class);
        $this->deployManager = new DeployManager($this->eventManager);
    }

    public function testEventsAreFiredForEachPackageDeploy(): void
    {
        $this->deployManager->addPackage($package1 = $this->createPackageEntry());
        $this->deployManager->addPackage($package2 = $this->createPackageEntry());

        $package1->getDeployStrategy()
            ->expects(self::once())
            ->method('deploy');

        $package2->getDeployStrategy()
            ->expects(self::once())
            ->method('deploy');

        $this->eventManager
            ->expects(self::exactly(4))
            ->method('dispatch')
            ->with(self::isInstanceOf(\MagentoHackathon\Composer\Magento\Event\PackageDeployEvent::class));

        $this->deployManager->doDeploy();
    }

    public function createPackageEntry(): \MagentoHackathon\Composer\Magento\Deploy\Manager\Entry
    {
        $entry = new Entry();
        $strategy = $this->getMockBuilder(\MagentoHackathon\Composer\Magento\Deploystrategy\None::class)
            ->setConstructorArgs(['src', 'dest'])
            ->getMock();
        $entry->setDeployStrategy($strategy);
        return $entry;
    }
}

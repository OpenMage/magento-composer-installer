<?php

namespace MagentoHackathon\Composer\Magento;

use Composer\IO\IOInterface;
use MagentoHackathon\Composer\Magento\Deploy\Manager\Entry;
use MagentoHackathon\Composer\Magento\Deploystrategy\Copy;
use MagentoHackathon\Composer\Magento\Deploystrategy\Move;
use MagentoHackathon\Composer\Magento\Event\EventManager;
use MagentoHackathon\Composer\Magento\Event\PackageDeployEvent;

/**
 * @see DeployManagerTest
 */
class DeployManager
{
    public const SORT_PRIORITY_KEY = 'magento-deploy-sort-priority';

    /**
     * @var Entry[]
     */
    protected array $packages = [];

    protected IOInterface $io;

    /**
     * an array with package names as key and priorities as value
     */
    protected array $sortPriority = [];

    public function __construct(
        protected EventManager $eventManager,
    ) {}

    public function addPackage(Entry $package): void
    {
        $this->packages[] = $package;
    }

    public function setSortPriority(array $priorities): void
    {
        $this->sortPriority = $priorities;
    }

    /**
     * uses the sortPriority Array to sort the packages.
     * Highest priority first.
     * Copy gets per default higher priority then others
     */
    protected function sortPackages(): void
    {
        $sortPriority = $this->sortPriority;
        $getPriorityValue = function (Entry $object) use ($sortPriority) {
            $packageName = (string) $object->getPackageName();
            if (isset($sortPriority[$packageName])) {
                return $sortPriority[$packageName];
            }

            if ($object->getDeployStrategy() instanceof Copy) {
                return 101;
            }

            return 100;
        };
        usort(
            $this->packages,
            function ($a, $b) use ($getPriorityValue): int {
                /** @var Entry $a */
                /** @var Entry $b */
                $aVal = $getPriorityValue($a);
                $bVal = $getPriorityValue($b);
                return $bVal <=> $aVal;
            },
        );
    }

    /**
     * Deploy all the queued packages
     */
    public function doDeploy(): void
    {
        $this->sortPackages();
        foreach ($this->packages as $package) {
            $this->eventManager->dispatch(new PackageDeployEvent('pre-package-deploy', $package));
            $package->getDeployStrategy()->deploy();
            $this->eventManager->dispatch(new PackageDeployEvent('post-package-deploy', $package));
        }
    }

    /**
     * @return Deploy\Manager\Entry[]
     */
    public function getEntries(): array
    {
        return $this->packages;
    }
}

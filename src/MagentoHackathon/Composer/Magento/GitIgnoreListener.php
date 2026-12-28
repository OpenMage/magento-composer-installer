<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento;

use MagentoHackathon\Composer\Magento\Event\PackageDeployEvent;
use MagentoHackathon\Composer\Magento\Event\PackageUnInstallEvent;

/**
 * Class GitIgnoreListener
 * @package MagentoHackathon\Composer\Magento
 * @author  Aydin Hassan <aydin@hotmail.co.uk>
 * @see GitIgnoreListenerTest
 */
class GitIgnoreListener
{
    public function __construct(
        protected GitIgnore $gitIgnore,
    ) {}

    /**
     * Add any files which were installed to the .gitignore
     */
    public function addNewInstalledFiles(PackageDeployEvent $packageDeployEvent): void
    {
        $this->gitIgnore->addMultipleEntries(
            $packageDeployEvent->getDeployEntry()->getDeployStrategy()->getDeployedFiles(),
        );
        $this->gitIgnore->write();
    }

    /**
     * Remove any files which were removed to the .gitignore
     */
    public function removeUnInstalledFiles(PackageUnInstallEvent $e): void
    {
        $this->gitIgnore->removeMultipleEntries($e->getInstalledFiles());
        $this->gitIgnore->write();
    }
}

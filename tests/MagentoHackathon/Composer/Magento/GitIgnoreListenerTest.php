<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento;

use MagentoHackathon\Composer\Magento\Deploy\Manager\Entry;
use MagentoHackathon\Composer\Magento\Deploystrategy\Symlink;
use MagentoHackathon\Composer\Magento\Event\PackageDeployEvent;
use MagentoHackathon\Composer\Magento\Event\PackageUnInstallEvent;
use PHPUnit\Framework\TestCase;

/**
 * Class GitIgnoreListenerTest
 * @package MagentoHackathon\Composer\Magento
 * @author  Aydin Hassan <aydin@hotmail.co.uk>
 */
final class GitIgnoreListenerTest extends TestCase
{
    private \MagentoHackathon\Composer\Magento\GitIgnoreListener $listener;

    /**
     * @var \PHPUnit\Framework\MockObject\MockObject&\MagentoHackathon\Composer\Magento\GitIgnore
     */
    private \PHPUnit\Framework\MockObject\MockObject $gitIgnore;

    protected function setUp(): void
    {
        $this->gitIgnore = $this->createMock(\MagentoHackathon\Composer\Magento\GitIgnore::class);

        $this->listener = new GitIgnoreListener($this->gitIgnore);
    }

    public function testAddNewInstalledFilesUpdatesGitIgnoreEntries(): void
    {
        $strategy = new Symlink('src', 'dest');
        $strategy->addDeployedFile('file1.txt');
        $strategy->addDeployedFile('file2.txt');
        $strategy->addDeployedFile('folder1/file3.txt');

        $entry = new Entry();
        $entry->setPackageName('some-package');
        $entry->setDeployStrategy($strategy);

        $e = new PackageDeployEvent('post-deploy-event', $entry);

        $this->gitIgnore
            ->expects(self::once())
            ->method('addMultipleEntries')
            ->with(['file1.txt', 'file2.txt', 'folder1/file3.txt']);

        $this->gitIgnore
            ->expects(self::once())
            ->method('write');

        $this->listener->addNewInstalledFiles($e);
    }

    public function testRemoveInstalledFilesUpdatesGitIgnoreEntries(): void
    {
        $package = new InstalledPackage('1.0.0', '1.0.0', ['file1.txt', 'file2.txt']);
        $e = new PackageUnInstallEvent('post-package-uninstall', $package);

        $this->gitIgnore
            ->expects(self::once())
            ->method('removeMultipleEntries')
            ->with(['file1.txt', 'file2.txt']);

        $this->listener->removeUnInstalledFiles($e);
    }
}

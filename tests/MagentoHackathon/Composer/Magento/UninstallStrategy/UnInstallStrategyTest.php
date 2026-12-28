<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\UnInstallStrategy;

use Composer\Util\Filesystem;
use MagentoHackathon\Composer\Magento\UnInstallStrategy\UnInstallStrategy;
use PHPUnit\Framework\TestCase;

/**
 * Class UnInstallStrategyTest
 * @author Aydin Hassan <aydin@hotmail.co.uk>
 */
final class UnInstallStrategyTest extends TestCase
{
    private ?string $testDirectory = null;

    public function testUnInstall(): void
    {
        $this->testDirectory    = sprintf('%s/%s', realpath(sys_get_temp_dir()), $this->name());
        $this->testDirectory    = str_replace('\\', '/', $this->testDirectory);
        $rootDir                = $this->testDirectory . '/root';
        mkdir($rootDir, 0777, true);

        $strategy   = new UnInstallStrategy(new FileSystem(), $rootDir);

        mkdir($rootDir . '/child1/secondlevelchild1', 0777, true);
        mkdir($rootDir . '/child2/secondlevelchild2', 0777, true);
        mkdir($rootDir . '/child3/secondlevelchild3', 0777, true);
        mkdir($rootDir . '/child4/secondlevelchild4', 0777, true);

        touch($rootDir . '/child1/secondlevelchild1/file1.txt');
        touch($rootDir . '/child2/secondlevelchild2/file2.txt');
        touch($rootDir . '/child3/secondlevelchild3/file3.txt');
        touch($rootDir . '/child4/secondlevelchild4/file4.txt');

        $files = [
            '/child1/secondlevelchild1/file1.txt',
            '/child2/secondlevelchild2/file2.txt',
            '/child3/secondlevelchild3/file3.txt',
            '/child4/secondlevelchild4/file4.txt',
        ];

        $strategy->unInstall($files);

        self::assertFileExists($rootDir);
        self::assertFileDoesNotExist($rootDir . '/child1');
        self::assertFileDoesNotExist($rootDir . '/child2');
        self::assertFileDoesNotExist($rootDir . '/child3');
        self::assertFileDoesNotExist($rootDir . '/child4');
    }

    public function testUnInstallDoesNotRemoveOtherFiles(): void
    {
        $this->testDirectory    = sprintf('%s/%s', realpath(sys_get_temp_dir()), $this->name());
        $this->testDirectory    = str_replace('\\', '/', $this->testDirectory);
        $rootDir                = $this->testDirectory . '/root';
        mkdir($rootDir, 0777, true);

        $strategy   = new UnInstallStrategy(new FileSystem(), $rootDir);

        mkdir($rootDir . '/child1/secondlevelchild1', 0777, true);
        mkdir($rootDir . '/child2/secondlevelchild2', 0777, true);
        mkdir($rootDir . '/child3/secondlevelchild3', 0777, true);
        mkdir($rootDir . '/child4/secondlevelchild4', 0777, true);

        touch($rootDir . '/child1/secondlevelchild1/file1.txt');
        touch($rootDir . '/child2/secondlevelchild2/file2.txt');
        touch($rootDir . '/child3/secondlevelchild3/file3.txt');
        touch($rootDir . '/child4/secondlevelchild4/file4.txt');
        touch($rootDir . '/child4/secondlevelchild4/file5.txt');

        $files = [
            '/child1/secondlevelchild1/file1.txt',
            '/child2/secondlevelchild2/file2.txt',
            '/child3/secondlevelchild3/file3.txt',
            '/child4/secondlevelchild4/file4.txt',
        ];

        $strategy->unInstall($files);

        self::assertFileExists($rootDir);
        self::assertFileDoesNotExist($rootDir . '/child1');
        self::assertFileDoesNotExist($rootDir . '/child2');
        self::assertFileDoesNotExist($rootDir . '/child3');
        self::assertFileDoesNotExist($rootDir . '/child4/secondlevelchild4/file4.txt');
        self::assertFileExists($rootDir . '/child4/secondlevelchild4/file5.txt');
    }

    public function testUnInstallDoesNotFollowSymlinks(): void
    {
        $this->testDirectory    = sprintf('%s/%s', realpath(sys_get_temp_dir()), $this->name());
        $this->testDirectory    = str_replace('\\', '/', $this->testDirectory);
        $rootDir                = $this->testDirectory . '/root';
        mkdir($rootDir, 0777, true);

        $strategy   = new UnInstallStrategy(new FileSystem(), $rootDir);

        $symLinkDestination     = $this->testDirectory . '/symlink_dest_dir';
        $symLinkDestination     = str_replace('\\', '/', $symLinkDestination);

        mkdir($symLinkDestination, 0777, true);
        mkdir($symLinkDestination . '/childfolder', 0777, true);
        touch($symLinkDestination . '/childfile');

        symlink($symLinkDestination, $rootDir . '/link');

        $strategy->unInstall(['/link']);

        self::assertFileExists($rootDir);
        self::assertFileDoesNotExist($rootDir . '/link');

        self::assertFileExists($symLinkDestination);
        self::assertFileExists($symLinkDestination . '/childfolder');
        self::assertFileExists($symLinkDestination . '/childfile');
    }

    protected function tearDown(): void
    {
        $fs = new Filesystem();
        $fs->remove($this->testDirectory);
    }
}

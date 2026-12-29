<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\Deploystrategy;

final class SymlinkDeploystrategy extends AbstractDeploystrategy
{
    public function __construct()
    {
        parent::__construct(self::class);
    }
    /**
     * @param string $src
     * @param string $dest
     * @return Symlink
     */
    public function getTestDeployStrategy($src, $dest): \MagentoHackathon\Composer\Magento\Deploystrategy\Symlink
    {
        return new Symlink($src, $dest);
    }

    /**
     * @param bool $isDir
     */
    public function getTestDeployStrategyFiletype($isDir = false): string
    {
        return self::TEST_FILETYPE_LINK;
    }

    public function testClean(): void
    {
        $src = 'local1.xml';
        $dest = 'local2.xml';
        touch($this->sourceDir . DIRECTORY_SEPARATOR . $src);
        self::assertIsReadable($this->sourceDir . DIRECTORY_SEPARATOR . $src);
        self::assertIsNotReadable($this->destDir . DIRECTORY_SEPARATOR . $dest);
        $this->strategy->create($src, $dest);
        self::assertIsReadable($this->destDir . DIRECTORY_SEPARATOR . $dest);
        unlink($this->destDir . DIRECTORY_SEPARATOR . $dest);
        $this->strategy->clean();
        self::assertIsNotReadable($this->destDir . DIRECTORY_SEPARATOR . $dest);
    }

    public function testChangeLinkLinux(): void
    {
        if ($this->isWindows()) {
            self::markTestSkipped('Test only runs on Linux');
        }

        $wrongFile  = sprintf('%s/%s', $this->sourceDir, 'wrong');
        $rightFile  = sprintf('%s/%s', $this->sourceDir, 'right');
        $link       = sprintf('%s/link', $this->destDir);

        touch($wrongFile);
        touch($rightFile);
        @unlink($link);

        symlink($wrongFile, $link);
        self::assertSame($wrongFile, $this->replaceSlashes(readlink($link)));

        $this->strategy->create(basename($rightFile), basename($link));
        self::assertEquals(realpath($rightFile), realpath(dirname($rightFile) . DS . readlink($link)));
    }

    public function testChangeLinkWindows(): void
    {
        if (!$this->isWindows()) {
            self::markTestSkipped('Test only runs on Windows');
        }

        $wrongFile  = sprintf('%s/%s', $this->sourceDir, 'wrong');
        $rightFile  = sprintf('%s/%s', $this->sourceDir, 'right');
        $link       = sprintf('%s/link', $this->destDir);

        touch($wrongFile);
        touch($rightFile);
        @unlink($link);

        symlink($wrongFile, $link);
        self::assertSame($wrongFile, $this->replaceSlashes(readlink($link)));

        $this->strategy->create(basename($rightFile), basename($link));
        self::assertSame($this->replaceSlashes(realpath($rightFile)), $this->replaceSlashes(readlink($link)));
    }


    public function testTargetDirWithChildDirExists(): void
    {
        $globSource = 'sourcedir/childdir';
        $sourceContents = "$globSource/test.xml";
        $this->mkdir($this->sourceDir . DS . dirname($globSource));
        $this->mkdir($this->sourceDir . DS . $globSource);
        touch($this->sourceDir . DS . $sourceContents);

        $dest = 'targetdir'; // this dir should contain the target child dir
        $this->mkdir($this->destDir . DS . $dest);
        $this->mkdir($this->destDir . DS . $dest . DS . basename($globSource));
        basename($globSource);
        basename($sourceContents);

        $this->strategy->setIsForced(false);
        $this->expectException(\ErrorException::class);
        $this->expectExceptionMessage('Target targetdir/childdir already exists');
        $this->strategy->create($globSource, $dest);
        //passthru("tree {$this->destDir}/$dest");
    }

    public function testTargetDirWithChildDirExistsForce(): void
    {
        $globSource = 'sourcedir/childdir';
        $sourceContents = "$globSource/test.xml";
        $this->mkdir($this->sourceDir . DS . dirname($globSource));
        $this->mkdir($this->sourceDir . DS . $globSource);
        touch($this->sourceDir . DS . $sourceContents);

        $dest = 'targetdir'; // this dir should contain the target child dir
        $this->mkdir($this->destDir . DS . $dest);
        $this->mkdir($this->destDir . DS . $dest . DS . basename($globSource));

        $testTarget = $this->destDir . DS . $dest . DS . basename($globSource) . DS . basename($sourceContents);

        $this->strategy->setIsForced(true);
        $this->strategy->create($globSource, $dest);
        //passthru("tree {$this->destDir}/$dest");

        self::assertFileExists($testTarget);
        $this->assertFileType($testTarget, self::TEST_FILETYPE_FILE);
        $this->assertFileType(dirname($testTarget), self::TEST_FILETYPE_LINK);
    }

    /**
     * @see https://github.com/magento-hackathon/magento-composer-installer/issues/121
     */
    public function testEmptyDirectoryCleanup(): void
    {
        $directory  = '/app/code/Jay/Ext1';
        $file       = $directory . '/file.txt';
        $this->mkdir($this->sourceDir . $directory);
        touch($this->sourceDir . $file);
        $this->strategy->setMappings([[$file, $file]]);

        $this->strategy->deploy();

        self::assertFileExists($this->destDir . $file);

        $this->strategy->clean();

        self::assertFileDoesNotExist($this->destDir . $file);
        self::assertFileDoesNotExist($this->destDir . $directory);
    }

    public function testDeployedFilesAreStored(): void
    {
        $source         = sprintf('%s/local1.xml', $this->sourceDir);
        $destination    = sprintf('%s/local2.xml', $this->destDir);
        touch($source);
        self::assertIsReadable($source);
        self::assertIsNotReadable($destination);
        $this->strategy->create('local1.xml', 'local2.xml');
        self::assertIsReadable($destination);
        unlink($destination);
        $this->strategy->clean();
        self::assertIsNotReadable($destination);

        self::assertSame(
            ['/local2.xml'],
            $this->strategy->getDeployedFiles(),
        );
    }

    public function testGlobFileResultsDoNotContainDoubleSlashesWhenDestinationDirectoryExists(): void
    {
        $this->mkdir(sprintf('%s/app/etc/modules/', $this->sourceDir));
        $this->mkdir(sprintf('%s/app/etc/modules', $this->destDir));
        touch(sprintf('%s/app/etc/modules/EcomDev_PHPUnit.xml', $this->sourceDir));
        touch(sprintf('%s/app/etc/modules/EcomDev_PHPUnitTest.xml', $this->sourceDir));

        $this->strategy->create('/app/etc/modules/*.xml', '/app/etc/modules/');

        $expected = [
            '/app/etc/modules/EcomDev_PHPUnit.xml',
            '/app/etc/modules/EcomDev_PHPUnitTest.xml',
        ];

        $result = $this->strategy->getDeployedFiles();
        sort($expected);
        sort($result);
        self::assertEquals($expected, $result);
    }

    public function isWindows(): bool
    {
        return strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';
    }
}

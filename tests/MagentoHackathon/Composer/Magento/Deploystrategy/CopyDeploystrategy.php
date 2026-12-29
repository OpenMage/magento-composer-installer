<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\Deploystrategy;

final class CopyDeploystrategy extends AbstractDeploystrategy
{
    public function __construct()
    {
        parent::__construct(self::class);
    }
    /**
     * @param string $src
     * @param string $dest
     * @return Copy
     */
    public function getTestDeployStrategy($src, $dest): \MagentoHackathon\Composer\Magento\Deploystrategy\Copy
    {
        return new Copy($src, $dest);
    }

    /**
     * @param bool $isDir
     */
    public function getTestDeployStrategyFiletype($isDir = false): string
    {
        if ($isDir) {
            return self::TEST_FILETYPE_DIR;
        }

        return self::TEST_FILETYPE_FILE;
    }

    public function testCopyDirToDirOfSameName(): void
    {
        $sourceRoot = 'root';
        $sourceContents = 'subdir/subdir/test.xml';

        $this->mkdir(sprintf('%s/%s/%s', $this->sourceDir, $sourceRoot, dirname($sourceContents)));
        touch(sprintf('%s/%s/%s', $this->sourceDir, $sourceRoot, $sourceContents));

        // intentionally using a differnt name to verify solution doesn't rely on identical src/dest paths
        $dest = 'dest/root';
        $this->mkdir(sprintf('%s/%s', $this->destDir, $dest));

        $testTarget = $this->destDir . DS . $dest . DS . $sourceContents;
        $this->strategy->setCurrentMapping([$sourceRoot, $dest]);

        $this->strategy->create($sourceRoot, $dest);
        self::assertFileExists($testTarget);

        $this->strategy->setIsForced(true);
        $this->strategy->create($sourceRoot, $dest);

        self::assertFileDoesNotExist(dirname($testTarget, 2) . DS . basename($testTarget));
    }

    public function testWildcardCopyToExistingDir(): void
    {
        $sourceContents = 'app/code/test.php';

        //create target directory before
        $this->mkdir(sprintf('%s/app/code', $this->destDir));
        $this->mkdir(sprintf('%s/app/code', $this->sourceDir));
        touch(sprintf('%s/%s', $this->sourceDir, $sourceContents));

        $dest = 'dest/root';
        $this->mkdir(sprintf('%s/%s/', $this->destDir, $dest));

        $testTarget = sprintf('%s/%s', $this->destDir, $sourceContents);
        $this->strategy->setMappings([['*', '/']]);

        $this->strategy->deploy();
        self::assertFileExists($testTarget);

        $this->strategy->setIsForced(true);
        $this->strategy->deploy();

        self::assertFileDoesNotExist(sprintf('%s/app/app/code/test.php', $this->destDir));
    }

    public function testDeployedFilesAreStored(): void
    {
        $sourceRoot = 'root';
        $sourceContents = 'subdir/subdir/test.xml';

        $this->mkdir($this->sourceDir . DS . $sourceRoot . DS . dirname($sourceContents));
        touch($this->sourceDir . DS . $sourceRoot . DS . $sourceContents);

        // intentionally using a differnt name to verify solution doesn't rely on identical src/dest paths
        $dest = 'dest/root';
        $this->mkdir($this->destDir . DS . $dest);

        $testTarget = $this->destDir . DS . $dest . DS . $sourceContents;
        $this->strategy->setCurrentMapping([$sourceRoot, $dest]);

        $this->strategy->setIsForced(true);
        $this->strategy->create($sourceRoot, $dest);

        self::assertFileDoesNotExist(dirname($testTarget, 2) . DS . basename($testTarget));

        self::assertSame(
            ['/dest/root/subdir/subdir/test.xml'],
            $this->strategy->getDeployedFiles(),
        );
    }
}

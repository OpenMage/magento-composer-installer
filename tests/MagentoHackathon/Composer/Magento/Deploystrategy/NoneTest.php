<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\Deploystrategy;

use org\bovigo\vfs\vfsStream;
use PHPUnit\Framework\TestCase;

if (!defined('DS')) {
    define('DS', DIRECTORY_SEPARATOR);
}

final class NoneTest extends TestCase
{
    public const URL_VFS_ROOT = 'vfsroot';

    private \MagentoHackathon\Composer\Magento\Deploystrategy\None $strategy;

    /**
     * @param string $input
     * @return string
     */
    protected function getVfsUrl($input)
    {
        return vfsStream::url(self::URL_VFS_ROOT . DS . $input);
    }

    protected function setUp(): void
    {
        vfsStream::setup(self::URL_VFS_ROOT);
        $sourceDir = $this->getVfsUrl('sourceDir');
        $destDir = $this->getVfsUrl('destDir');
        $this->strategy = new None($sourceDir, $destDir);
    }

    public function testCreate(): void
    {
        $src = 'test1';
        $dest = 'test2';

        //create the source directory
        mkdir($this->getVfsUrl('sourceDir' . DS . $src), 0777, true);

        self::assertDirectoryExists($this->getVfsUrl('sourceDir' . DS . $src));
        self::assertDirectoryDoesNotExist($this->getVfsUrl('destDir' . DS . $dest));

        //run the none deploy strategy
        $this->strategy->create($src, $dest);

        //check that everything is still the same
        self::assertDirectoryExists($this->getVfsUrl('sourceDir' . DS . $src));
        self::assertDirectoryDoesNotExist($this->getVfsUrl('destDir' . DS . $dest));
    }

    public function testDeployedFilesIsEmpty(): void
    {
        $src = 'test1';
        $dest = 'test2';

        //create the source directory
        mkdir($this->getVfsUrl('sourceDir' . DS . $src), 0777, true);

        self::assertDirectoryExists($this->getVfsUrl('sourceDir' . DS . $src));
        self::assertDirectoryDoesNotExist($this->getVfsUrl('destDir' . DS . $dest));

        //run the none deploy strategy
        self::assertTrue($this->strategy->create($src, $dest));

        //check that everything is still the same
        self::assertDirectoryExists($this->getVfsUrl('sourceDir' . DS . $src));
        self::assertDirectoryDoesNotExist($this->getVfsUrl('destDir' . DS . $dest));

        self::assertSame(
            [],
            $this->strategy->getDeployedFiles(),
        );
    }
}

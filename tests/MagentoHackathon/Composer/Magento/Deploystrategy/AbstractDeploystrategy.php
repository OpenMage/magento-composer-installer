<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\Deploystrategy;

use Composer\Util\Filesystem;
use PHPUnit\Framework\TestCase;

if (! defined('DS')) {
    define('DS', DIRECTORY_SEPARATOR);
}

abstract class AbstractDeploystrategy extends TestCase
{
    public const TEST_FILETYPE_FILE = 'file';
    public const TEST_FILETYPE_LINK = 'link';
    public const TEST_FILETYPE_DIR  = 'dir';

    /**
     * @var DeploystrategyAbstract
     */
    protected $strategy;
    /**
     * @var  string
     */
    protected $sourceDir;

    /**
     * @var string
     */
    protected $destDir;
    /**
     * @var Filesystem;
     */
    protected $filesystem;

    /**
     * @abstract
     * @param string $src
     * @param string $dest
     * @return DeploystrategyAbstract
     */
    abstract public function getTestDeployStrategy($src, $dest);

    /**
     * @abstract
     * @param bool $isDir
     * @return string
     */
    abstract public function getTestDeployStrategyFiletype($isDir = false);

    /**
     * Sets up the fixture, for example, opens a network connection.
     * This method is called before a test is executed.
     */
    protected function setUp(): void
    {
        $this->filesystem = new Filesystem();
        $tmpDir = $this->replaceSlashes(sys_get_temp_dir());
        $this->sourceDir = sprintf('%s/%s/module_dir', $tmpDir, $this->name());
        $this->destDir = sprintf('%s/%s/magento_dir', $tmpDir, $this->name());
        $this->filesystem->ensureDirectoryExists($this->sourceDir);
        $this->filesystem->ensureDirectoryExists($this->destDir);

        $this->strategy = $this->getTestDeployStrategy($this->sourceDir, $this->destDir);
    }

    /**
     * Tears down the fixture, for example, closes a network connection.
     * This method is called after a test is executed.
     */
    protected function tearDown(): void
    {
        $this->filesystem->remove($this->sourceDir);
        $this->filesystem->remove($this->destDir);
    }

    /**
     * @param string $file
     * @param string $type
     * @throws \InvalidArgumentException
     * @throws \PHPUnit\Framework\AssertionFailedError
     */
    public function assertFileType($file, $type)
    {
        switch ($type) {
            case self::TEST_FILETYPE_FILE:
                $result = is_file($file) && ! is_link($file);
                break;
            case self::TEST_FILETYPE_LINK:
                $file = rtrim($file, '/\\');
                $result = is_link($file);
                break;
            case self::TEST_FILETYPE_DIR:
                $result = is_dir($file) && ! is_link($file);
                break;
            default:
                throw new \InvalidArgumentException(
                    'Invalid file type argument: ' . $type,
                );
        }
        if (! $result) {
            //echo "\n$file\n";
            //passthru("ls -l " . $file);
            if (is_dir($file) && ! is_link($file)) {
                $realType = 'dir';
            } elseif (is_link($file)) {
                $realType = 'link';
            } elseif (is_file($file) && ! is_link($file)) {
                $realType = 'file';
            } else {
                $realType = 'unknown';
            }
            throw new \PHPUnit\Framework\AssertionFailedError(
                "Failed to assert that the $file is of type $type, found type $realType instead.",
            );
        }
    }

    protected function mkdir($dir, $recursive = true)
    {
        if (file_exists($dir)) {
            if (is_dir($dir)) {
                return true;
            }
            throw new \Exception("mkdir('$dir') already exists and is a file");
        }
        return mkdir($dir, 0777, $recursive);
    }

    public function testGetMappings(): void
    {
        $mappingData = ['test', 'test2'];
        $this->strategy->setMappings([$mappingData]);
        self::assertIsArray($this->strategy->getMappings());
        $firstValue = $this->strategy->getMappings();
        self::assertEquals(array_pop($firstValue), $mappingData);
    }

    public function testAddMapping(): void
    {
        $this->strategy->setMappings([]);
        $this->strategy->addMapping('t1', 't2');
        self::assertIsArray($this->strategy->getMappings());
        $firstValue = $this->strategy->getMappings();
        self::assertEquals(['t1', 't2'], array_pop($firstValue));
    }

    public function testCreate(): void
    {
        $src = 'local1.xml';
        $dest = 'local2.xml';
        touch($this->sourceDir . DS . $src);
        self::assertIsReadable($this->sourceDir . DS . $src);
        self::assertIsNotReadable($this->destDir . DS . $dest);
        $this->strategy->setCurrentMapping([$src, $dest]);
        $this->strategy->create($src, $dest);
        self::assertIsReadable($this->destDir . DS . $dest);
    }

    public function testCopyDirToDir(): void
    {
        $src = 'hello1';
        $dest = 'hello2';
        $this->mkdir($this->sourceDir . DS . $src);
        touch($this->sourceDir . DS . $src . DS . 'local.xml');
        self::assertIsReadable($this->sourceDir . DS . $src . DS . 'local.xml');
        self::assertIsNotReadable($this->destDir . DS . $dest . DS . 'local.xml');
        $this->strategy->setCurrentMapping([$src, $dest]);
        $this->strategy->create($src, $dest);
        self::assertIsReadable($this->destDir . DS . $dest . DS . 'local.xml');
    }

    public function testGlobTargetDirExists(): void
    {
        $globSource = 'sourcedir/test.xml';
        $this->mkdir($this->sourceDir . DS . dirname($globSource));
        touch($this->sourceDir . DS . $globSource);

        $dest = 'targetdir'; // this dir should contain the target
        $this->mkdir($this->destDir . DS . $dest);

        $testTarget = $this->destDir . DS . $dest . DS . basename($globSource);

        $this->strategy->setCurrentMapping([$globSource, $dest]);
        $this->strategy->create($globSource, $dest);

        $this->assertFileType(dirname($testTarget), self::TEST_FILETYPE_DIR);
        self::assertFileExists($testTarget);
        $this->assertFileType($testTarget, $this->getTestDeployStrategyFiletype());
    }

    public function testTargetDirWithChildDirExists(): void
    {
        $globSource = 'sourcedir/childdir';
        $sourceContents = "$globSource/test.xml";
        $this->mkdir($this->sourceDir . DS . $globSource);
        touch($this->sourceDir . DS . $sourceContents);

        $dest = 'targetdir'; // this dir should contain the target child dir
        $this->mkdir($this->destDir . DS . $dest . DS . basename($globSource));

        $testTarget = $this->destDir . DS . $dest . DS . basename($globSource) . DS . basename($sourceContents);

        $this->strategy->setCurrentMapping([$globSource, $dest]);
        $this->strategy->create($globSource, $dest);
        //passthru("tree {$this->destDir}/$dest");

        self::assertFileExists($testTarget);
        $this->assertFileType($testTarget, self::TEST_FILETYPE_FILE);
    }

    public function testTargetDirWithChildDirNotExists(): void
    {
        $globSource = 'sourcedir/childdir';
        $sourceContents = "$globSource/test.xml";
        $this->mkdir($this->sourceDir . DS . $globSource);
        touch($this->sourceDir . DS . $sourceContents);

        $dest = 'targetdir'; // this dir should contain the target child dir
        $this->mkdir($this->destDir . DS . $dest);

        $testTarget = $this->destDir . DS . $dest . DS . basename($globSource) . DS . basename($sourceContents);

        $this->strategy->setCurrentMapping([$globSource, $dest]);
        $this->strategy->create($globSource, $dest);
        //passthru("tree {$this->destDir}/$dest");

        self::assertFileExists($testTarget);
        $this->assertFileType($testTarget, self::TEST_FILETYPE_FILE);
    }

    public function testGlobTargetDirDoesNotExists(): void
    {
        $globSource = 'sourcedir/test.xml';
        $this->mkdir($this->sourceDir . DS . dirname($globSource));
        touch($this->sourceDir . DS . $globSource);

        $dest = 'targetdir'; // this will be the target!

        $testTarget = $this->destDir . DS . $dest;

        $this->strategy->setCurrentMapping([$globSource, $dest]);
        $this->strategy->create($globSource, $dest);

        $this->assertFileType(dirname($testTarget), self::TEST_FILETYPE_DIR);
        self::assertFileExists($testTarget);
        $this->assertFileType($testTarget, $this->getTestDeployStrategyFiletype());
    }

    public function testGlobSlashDirectoryExists(): void
    {
        $globSource = 'sourcedir/test.xml';
        $this->mkdir($this->sourceDir . DS . dirname($globSource));
        touch($this->sourceDir . DS . $globSource);

        $dest = 'targetdir/';
        $this->mkdir($this->destDir . DS . $dest);

        $testTarget = $this->destDir . DS . $dest . basename($globSource);

        // second create has to identify symlink
        $this->strategy->setCurrentMapping([$globSource, $dest]);
        $this->strategy->create($globSource, $dest);

        $this->assertFileType(dirname($testTarget), self::TEST_FILETYPE_DIR);
        self::assertFileExists($testTarget);
        $this->assertFileType($testTarget, $this->getTestDeployStrategyFiletype());
    }

    public function testGlobSlashDirectoryDoesNotExists(): void
    {
        $globSource = 'sourcedir/test.xml';
        $this->mkdir($this->sourceDir . DS . dirname($globSource));
        touch($this->sourceDir . DS . $globSource);

        $dest = 'targetdir/'; // the target should be created inside this dir because of the slash

        $testTarget = $this->destDir . DS . $dest . basename($globSource);

        // second create has to identify symlink
        $this->strategy->setCurrentMapping([$globSource, $dest]);
        $this->strategy->create($globSource, $dest);

        $this->assertFileType(dirname($testTarget), self::TEST_FILETYPE_DIR);
        self::assertFileExists($testTarget);
        $this->assertFileType($testTarget, $this->getTestDeployStrategyFiletype());
    }

    public function testGlobWildcardTargetDirDoesNotExist(): void
    {
        $globSource = 'sourcedir/*';
        $glob_dir = dirname($globSource);
        $files = ['test1.xml', 'test2.xml'];
        $this->mkdir($this->sourceDir . DS . $glob_dir);
        foreach ($files as $file) {
            touch($this->sourceDir . DS . $glob_dir . DS . $file);
        }

        $dest = 'targetdir';

        $this->strategy->setCurrentMapping([$globSource, $dest]);
        $this->strategy->create($globSource, $dest);

        $targetDir = $this->destDir . DS . $dest;
        self::assertFileExists($targetDir);
        $this->assertFileType($targetDir, self::TEST_FILETYPE_DIR);


        foreach ($files as $file) {
            $testTarget = $this->destDir . DS . $dest . DS . $file;
            self::assertFileExists($testTarget);
            $this->assertFileType($testTarget, $this->getTestDeployStrategyFiletype());
        }
    }

    public function testGlobWildcardTargetDirDoesExist(): void
    {
        $globSource = 'sourcedir/*';
        $glob_dir = dirname($globSource);
        $files = ['test1.xml', 'test2.xml'];
        $this->mkdir($this->sourceDir . DS . $glob_dir);
        foreach ($files as $file) {
            touch($this->sourceDir . DS . $glob_dir . DS . $file);
        }

        $dest = 'targetdir';
        $this->mkdir($this->destDir . DS . $dest);

        $this->strategy->setCurrentMapping([$globSource, $dest]);
        $this->strategy->create($globSource, $dest);

        $targetDir = $this->destDir . DS . $dest;
        self::assertFileExists($targetDir);
        $this->assertFileType($targetDir, self::TEST_FILETYPE_DIR);


        foreach ($files as $file) {
            $testTarget = $this->destDir . DS . $dest . DS . $file;
            self::assertFileExists($testTarget);
            $this->assertFileType($testTarget, $this->getTestDeployStrategyFiletype());
        }
    }

    public function testSourceAndTargetAreDirsDoNotExist(): void
    {
        $fixtures = [
            ['sourcedir', 'targetdir'],
            ['sourcedir', 'targetdir/'],
            ['sourcedir/', 'targetdir/'],
            ['sourcedir/', 'targetdir'],
        ];
        if (getenv('TRAVIS') == 'true' && $this->getTestDeployStrategyFiletype() == self::TEST_FILETYPE_LINK) {
            self::markTestSkipped(
                'travis seems to find a dir instead of a link in certain cases which are not easy reproducable',
            );
        }
        foreach ($fixtures as $fixture) {
            $this->tearDown();
            $this->setUp();

            [$globSource, $dest] = $fixture;
            $sourceDirContent = 'test.xml';
            $this->mkdir($this->sourceDir . DS . $globSource);
            touch($this->sourceDir . DS . $globSource . DS . $sourceDirContent);

            // The target should be created AS THE THIS DIRECTORY because the target dir doesn't exist

            $testTarget = $this->destDir . DS . $dest;
            $testTargetContent = $testTarget . DS . $sourceDirContent;

            $this->strategy->setCurrentMapping([$globSource, $dest]);
            $this->strategy->create($globSource, $dest);

            self::assertFileExists($testTarget);
            $this->assertFileType($testTarget, $this->getTestDeployStrategyFiletype(self::TEST_FILETYPE_DIR));

            self::assertFileExists($testTargetContent);
            $this->assertFileType($testTargetContent, self::TEST_FILETYPE_FILE);
        }
    }

    public function testSourceAndTargetAreDirsDoExist(): void
    {
        $fixtures = [
            ['sourcedir', 'targetdir'],
            ['sourcedir', 'targetdir/'],
            ['sourcedir/', 'targetdir/'],
            ['sourcedir/', 'targetdir'],
        ];
        if (getenv('TRAVIS') == 'true' && $this->getTestDeployStrategyFiletype() == self::TEST_FILETYPE_LINK) {
            self::markTestSkipped(
                'travis seems to find a dir instead of a link in certain cases which are not easy reproducable',
            );
        }
        foreach ($fixtures as $fixture) {
            $this->tearDown();
            $this->setUp();

            [$globSource, $dest] = $fixture;
            $sourceDirContent = 'test.xml';
            $this->mkdir($this->sourceDir . DS . $globSource);
            touch($this->sourceDir . DS . $globSource . DS . $sourceDirContent);

            $this->mkdir($this->destDir . DS . $dest);

            // The target should be created INSIDE the target directory because the target dir exists exist
            // This is how bash commands (and therefore modman) process source and target

            $testTarget = $this->destDir . DS . $dest . DS . basename($globSource);
            $testTargetContent = $testTarget . DS . $sourceDirContent;

            $this->strategy->setCurrentMapping([$globSource, $dest]);
            $this->strategy->create($globSource, $dest);

            self::assertFileExists($testTarget);
            $this->assertFileType($testTarget, $this->getTestDeployStrategyFiletype(self::TEST_FILETYPE_DIR));

            self::assertFileExists($testTargetContent);
            $this->assertFileType($testTargetContent, self::TEST_FILETYPE_FILE);
        }
    }

    public function testCleanStoresAllRemovedFiles(): void
    {
        $directory  = '/app/code/Vendor/Module';
        $file1      = $directory . '/file1.txt';
        $file2      = $directory . '/file2.txt';
        $this->mkdir($this->sourceDir . $directory);
        touch($this->sourceDir . $file1);
        touch($this->sourceDir . $file2);
        $this->strategy->setMappings([[$file1, $file1], [$file2, $file2]]);

        $this->strategy->deploy();

        self::assertFileExists($this->destDir . $file1);
        self::assertFileExists($this->destDir . $file2);

        $this->strategy->clean();

        self::assertFileDoesNotExist($this->destDir . $file1);
        self::assertFileDoesNotExist($this->destDir . $file2);
        self::assertFileDoesNotExist($this->destDir . $directory);

        self::assertEquals(
            [$file1, $file2],
            $this->strategy->getRemovedFiles(),
        );
    }

    protected function replaceSlashes(string $str): string
    {
        return str_replace('\\', '/', $str);
    }
}

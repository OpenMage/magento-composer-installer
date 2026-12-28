<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\Repository;

use MagentoHackathon\Composer\Magento\InstalledPackage;
use MagentoHackathon\Composer\Magento\InstalledPackageDumper;
use org\bovigo\vfs\vfsStream;
use org\bovigo\vfs\vfsStreamDirectory;
use PHPUnit\Framework\TestCase;

/**
 * Class InstalledFilesFilesystemRepositoryTest
 * @package MagentoHackathon\Composer\Magento\Repository
 * @author Aydin Hassan <aydin@wearejh.com>
 */
final class InstalledFilesFilesystemRepositoryTest extends TestCase
{
    private InstalledPackageFileSystemRepository $repository;

    private string $filePath;

    private vfsStreamDirectory $root;

    protected function setUp(): void
    {
        $this->root         = vfsStream::setup('root');
        $this->filePath     = vfsStream::url('root/mappings.json');
        $this->repository   = new InstalledPackageFileSystemRepository($this->filePath, new InstalledPackageDumper());
    }

    public function testExceptionIsThrownIfDbFileExistsButIsNotWritable(): void
    {
        vfsStream::newFile('mappings.json')->at($this->root);
        chmod($this->filePath, 0400);
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('File "vfs://root/mappings.json" is not writable');
        new InstalledPackageFilesystemRepository($this->filePath, new InstalledPackageDumper());
    }

    public function testExceptionIsThrownIfDbFileExistsButIsNotReadable(): void
    {
        vfsStream::newFile('mappings.json')->at($this->root);
        chmod($this->filePath, 0200);
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('File "vfs://root/mappings.json" is not readable');
        new InstalledPackageFilesystemRepository($this->filePath, new InstalledPackageDumper());
    }

    public function testExceptionIsThrownIfDbDoesNotExistAndFolderIsNotWritable(): void
    {
        chmod(dirname($this->filePath), 0400);
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Directory "vfs://root" is not writable');
        new InstalledPackageFilesystemRepository($this->filePath, new InstalledPackageDumper());
    }

    public function testGetInstalledMappingsThrowsExceptionIfPackageNotFound(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Package Installed Files for: "not-here" not found');
        $this->repository->findByPackageName('not-here');
    }

    public function testGetInstalledMappingsReturnsMappingsCorrectly(): void
    {
        $files = [
            'file1',
            'file2',
            'file3',
        ];

        $data = [[
            'packageName' => 'some-package',
            'version' => '1.0.0',
            'installedFiles' => $files,
        ]];
        file_put_contents($this->filePath, json_encode($data));
        $package = $this->repository->findByPackageName('some-package');
        self::assertEquals($files, $package->getInstalledFiles());
        self::assertEquals('some-package', $package->getName());
        self::assertInstanceOf(\MagentoHackathon\Composer\Magento\InstalledPackage::class, $package);
    }

    public function testExceptionIsThrownIfDuplicatePackageIsAdded(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Package: "some-package" is already installed');

        $package = new InstalledPackage('some-package', '1.0.0', []);
        $this->repository->add($package);
        $this->repository->add($package);
    }

    public function testAddInstalledMappings(): void
    {
        $files = [
            'file1',
            'file2',
            'file3',
        ];

        $expected = [[
            'packageName' => 'some-package',
            'version' => '1.0.0',
            'installedFiles' => $files,
        ]];
        $package = new InstalledPackage('some-package', '1.0.0', $files);
        $this->repository->add($package);
        unset($this->repository);
        self::assertEquals($expected, json_decode(file_get_contents($this->filePath), true));
    }

    public function testExceptionIsThrownIfRemovingMappingsWhichDoNotExist(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Package: "some-package" not found');
        $this->repository->remove(new InstalledPackage('some-package', '1.0.0', []));
    }

    public function testCanSuccessfullyRemovePackageMappings(): void
    {
        $package = new InstalledPackage('some-package', '1.0.0', []);
        $this->repository->add($package);
        self::assertCount(1, $this->repository->findAll());

        $this->repository->remove($package);
        self::assertCount(0, $this->repository->findAll());
    }

    public function testFileIsNotWrittenIfNoChanges(): void
    {
        $files = [
            'file1',
            'file2',
            'file3',
        ];

        $expected = [[
            'packageName' => 'some-package',
            'installedFiles' => $files,
        ]];

        file_put_contents($this->filePath, json_encode($expected));
        $writeTime = filemtime($this->filePath);
        unset($this->repository);
        clearstatcache();

        self::assertEquals($writeTime, filemtime($this->filePath));
    }

    public function testFindAllPackages(): void
    {
        self::assertEmpty($this->repository->findAll());
        $package = new InstalledPackage('some-package', '1.0.0', []);
        $this->repository->add($package);
        self::assertCount(1, $this->repository->findAll());
        self::assertSame([$package], $this->repository->findAll());
    }

    protected function tearDown(): void
    {
        unset($this->repository);
    }
}

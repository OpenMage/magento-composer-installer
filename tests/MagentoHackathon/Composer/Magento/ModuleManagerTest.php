<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento;

use Composer\Package\Package;
use MagentoHackathon\Composer\Magento\Event\EventManager;
use MagentoHackathon\Composer\Magento\Factory\InstallStrategyFactory;
use MagentoHackathon\Composer\Magento\Factory\ParserFactoryInterface;
use MagentoHackathon\Composer\Magento\Parser\Parser;
use MagentoHackathon\Composer\Magento\Repository\InstalledPackageFileSystemRepository;
use MagentoHackathon\Composer\Magento\UnInstallStrategy\UnInstallStrategyInterface;
use org\bovigo\vfs\vfsStream;
use PHPUnit\Framework\TestCase;

/**
 * Class ModuleManagerTest
 * @package MagentoHackathon\Composer\Magento
 * @author  Aydin Hassan <aydin@hotmail.co.uk>
 */
final class ModuleManagerTest extends TestCase
{
    private ModuleManager $moduleManager;
    private InstalledPackageFileSystemRepository $installedPackageRepository;

    protected function setUp(): void
    {
        vfsStream::setup('root');
        $this->installedPackageRepository = new InstalledPackageFileSystemRepository(
            vfsStream::url('root/installed.json'),
            new InstalledPackageDumper(),
        );

        $config = new ProjectConfig([], ['config' => ['vendor-dir' => 'vendor']]);

        $parserFactory = $this->createMock(ParserFactoryInterface::class);
        $parserFactory
            ->expects(self::any())
            ->method('make')
            ->willReturn(self::createStub(Parser::class));

        $installStrategyFactory = new InstallStrategyFactory($config, $parserFactory);
        $this->moduleManager = new ModuleManager(
            $this->installedPackageRepository,
            new EventManager(),
            $config,
            self::createStub(UnInstallStrategyInterface::class),
            $installStrategyFactory,
        );
    }

    public function testPackagesRemovedFromComposerAreMarkedForUninstall(): void
    {
        $composerInstalledPackages = [
            new Package('vendor/package1', '1.0.0', 'vendor/package1'),
        ];

        $installedMagentoPackages = [
            new InstalledPackage('vendor/package1', '1.0.0', []),
            new InstalledPackage('vendor/package2', '1.0.0', []),
        ];

        $this->installedPackageRepository->add($installedMagentoPackages[0]);
        $this->installedPackageRepository->add($installedMagentoPackages[1]);

        $result = $this->moduleManager->updateInstalledPackages($composerInstalledPackages);

        self::assertEmpty($result[1]);
        self::assertSame([$installedMagentoPackages[1]], array_values($result[0]));
    }

    public function testPackagesNotInstalledAreMarkedForInstall(): void
    {
        $composerInstalledPackages = [
            new Package('vendor/package1', '1.0.0', 'vendor/package1'),
        ];

        $result = $this->moduleManager->updateInstalledPackages($composerInstalledPackages);
        self::assertEmpty($result[0]);
        self::assertSame([$composerInstalledPackages[0]], $result[1]);
    }

    public function testUpdatedPackageIsMarkedForUninstallAndReInstall(): void
    {
        $composerInstalledPackages = [
            new Package('vendor/package1', '1.1.0', 'vendor/package1'),
        ];

        $installedMagentoPackages = [
            new InstalledPackage('vendor/package1', '1.0.0', []),
        ];

        $this->installedPackageRepository->add($installedMagentoPackages[0]);

        $result = $this->moduleManager->updateInstalledPackages($composerInstalledPackages);
        self::assertSame([$installedMagentoPackages[0]], $result[0]);
        self::assertSame([$composerInstalledPackages[0]], $result[1]);
    }

    public function testMultipleInstallsAndUnInstalls(): void
    {
        $composerInstalledPackages = [
            new Package('vendor/package1', '1.1.0', 'vendor/package1'),
            new Package('vendor/package2', '1.1.0', 'vendor/package2'),
        ];

        $installedMagentoPackages = [
            new InstalledPackage('vendor/package1', '1.0.0', []),
            new InstalledPackage('vendor/package2', '1.0.0', []),
        ];

        $this->installedPackageRepository->add($installedMagentoPackages[0]);
        $this->installedPackageRepository->add($installedMagentoPackages[1]);

        $result = $this->moduleManager->updateInstalledPackages($composerInstalledPackages);
        self::assertSame($installedMagentoPackages, $result[0]);
        self::assertSame($composerInstalledPackages, $result[1]);
    }

    public function testEmptyComposerInstalledPackages(): void
    {
        $installedMagentoPackages = [
            new InstalledPackage('vendor/package1', '1.0.0', []),
            new InstalledPackage('vendor/package2', '1.0.0', []),
        ];

        $this->installedPackageRepository->add($installedMagentoPackages[0]);
        $this->installedPackageRepository->add($installedMagentoPackages[1]);

        $result = $this->moduleManager->updateInstalledPackages([]);
        self::assertSame($installedMagentoPackages, $result[0]);
        self::assertEmpty($result[1]);
    }

    public function testDevMasterAndLikeVersionsTriggerReInstallOnNewVersions(): void
    {
        $packageOld = new Package('vendor/package', '9999999-dev', 'vendor/package');
        $packageOld->setSourceReference('7a120f9589db758b626f3b7011e4ab922239f1f4');

        $packageNew = new Package('vendor/package', '9999999-dev', 'vendor/package');
        $packageNew->setSourceReference('aeb485dc658ac02c2136200a592bcdc5ee1ea9f9');

        self::assertCount(0, $this->installedPackageRepository->findAll());
        $this->moduleManager->updateInstalledPackages([$packageOld]);

        self::assertCount(1, $this->installedPackageRepository->findAll());
        self::assertSame(
            '9999999-dev-7a120f9589db758b626f3b7011e4ab922239f1f4',
            $this->installedPackageRepository->findByPackageName('vendor/package')->getVersion(),
        );

        $this->moduleManager->updateInstalledPackages([$packageNew]);

        self::assertCount(1, $this->installedPackageRepository->findAll());
        self::assertSame(
            '9999999-dev-aeb485dc658ac02c2136200a592bcdc5ee1ea9f9',
            $this->installedPackageRepository->findByPackageName('vendor/package')->getVersion(),
        );
    }

    public function testPackageCaseDoesNotAffectModuleComparisons(): void
    {
        self::assertCount(0, $this->installedPackageRepository->findAll());

        $package = new Package('openmage-module-fostering/kreativkonzentrat_glossary', '0.5.0', '0.5.0');
        $this->moduleManager->updateInstalledPackages([$package]);

        self::assertCount(1, $this->installedPackageRepository->findAll());

        $this->moduleManager->updateInstalledPackages([$package]);
        self::assertCount(1, $this->installedPackageRepository->findAll());
    }
}

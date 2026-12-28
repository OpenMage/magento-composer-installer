<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento;

use Composer\Composer;
use Composer\Config;
use Composer\Factory;
use Composer\Installer\InstallationManager;
use Composer\IO\NullIO;
use Composer\Package\AliasPackage;
use Composer\Package\Package;
use Composer\Package\RootPackage;
use Composer\Plugin\CommandEvent;
use Composer\Repository\RepositoryFactory;
use Composer\Repository\RepositoryManager;
use Composer\Repository\WritableArrayRepository;
use Composer\Script\Event;
use MagentoHackathon\Composer\Magento\Event\EventManager;
use org\bovigo\vfs\vfsStream;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use ReflectionObject;

/**
 * Class PluginTest
 * @package MagentoHackathon\Composer\Magento
 * @author  Aydin Hassan <aydin@hotmail.co.uk>
 */
final class PluginTest extends TestCase
{
    private Composer $composer;
    /**
     * @var MockObject&NullIO
     */
    private MockObject $io;
    private MockObject $plugin;
    /**
     * @var MockObject&EventManager
     */
    private MockObject $eventManager;

    private function buildComposerObject(): Composer
    {
        return Factory::create($this->io);
    }

    protected function setUp(): void
    {
        $this->io = $this->createMock(NullIO::class);
        $this->composer = $this->buildComposerObject();
        $config = $this->createMock(Config::class);
        $this->composer->setConfig($config);
        vfsStream::setup('root', null, ['vendor' => ['bin' => []], 'htdocs' => []]);

        $config->expects(self::any())
            ->method('get')
            ->willReturnCallback(function (string $value) {
                switch ($value) {
                    case 'vendor-dir':
                        return vfsStream::url('root/vendor');
                    case 'bin-dir':
                        return vfsStream::url('root/vendor/bin');
                }
            });

        $config->expects(self::any())
            ->method('all')
            ->willReturn([
                'repositories' => [],
                'config' => [
                    'vendor-dir' => vfsStream::url('root/vendor'),
                    'bin-dir' => vfsStream::url('root/vendor/bin'),
                ],
            ]);


        $this->plugin = $this->getMockBuilder(Plugin::class)
            ->onlyMethods(['getEventManager', 'getModuleManager'])
            ->getMock();

        RepositoryFactory::manager(
            $this->io,
            $config,
            Factory::createHttpDownloader($this->io, $config),
        );

        $this->eventManager = $this->createMock(EventManager::class);
        $this->plugin
            ->expects(self::any())
            ->method('getEventManager')
            ->willReturn($this->eventManager);
    }

    public function testInitDeployManagerRegistersGitIgnoreListenerIfConfigPermits(): void
    {
        $rootPackage = $this->createRootPackage([
            ProjectConfig::AUTO_APPEND_GITIGNORE_KEY => true,
        ]);

        $this->composer->setPackage($rootPackage);

        $events = [];
        $this->eventManager
            ->expects(self::exactly(2))
            ->method('listen')
            ->willReturnCallback(function (string $event, callable $callback) use (&$events): void {
                $this->assertIsCallable($callback);
                $events[] = $event;
            });

        $this->plugin->activate($this->composer, $this->io);

        self::assertSame(['post-package-deploy', 'post-package-uninstall'], $events);
    }

    public function testDebugListenerIsAttached(): void
    {
        $this->io
            ->expects(self::any())
            ->method('isDebug')
            ->willReturn(true);

        $this->composer->setPackage($this->createRootPackage());

        $this->eventManager
            ->expects(self::once())
            ->method('listen')
            ->with('pre-package-deploy', self::isInstanceOf('Closure'));

        $this->plugin->activate($this->composer, $this->io);
    }

    public function testOnlyMagentoModulePackagesArePassedToModuleManager(): void
    {
        $this->composer->setPackage($this->createRootPackage());
        $this->plugin->activate($this->composer, $this->io);
        $moduleManagerMock = $this->getMockBuilder(ModuleManager::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['updateInstalledPackages'])
            ->getMock();

        $this->plugin
            ->expects(self::any())
            ->method('getModuleManager')
            ->willReturn($moduleManagerMock);

        $mPackage1      = $this->createPackage('magento/module1', 'magento-module');
        $mPackage2      = $this->createPackage('magento/module2', 'magento-module');
        $normalPackage  = $this->createPackage('normal/module', 'other-module');
        $lRepository    = $this->composer->getRepositoryManager()->getLocalRepository();
        $lRepository->addPackage($mPackage1);
        $lRepository->addPackage($mPackage2);
        $lRepository->addPackage($normalPackage);

        $moduleManagerMock
            ->expects(self::once())
            ->method('updateInstalledPackages')
            ->with([$mPackage1, $mPackage2]);

        $this->plugin->onNewCodeEvent(new Event('event', $this->composer, $this->io));
    }

    public function testRootPackageIsIncludedIfConfigPermits(): void
    {
        $rootPackage = $this->createRootPackage(['include-root-package' => true], 'magento-module');
        $this->composer->setPackage($rootPackage);
        $this->plugin->activate($this->composer, $this->io);
        $moduleManagerMock = $this->getMockBuilder(ModuleManager::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['updateInstalledPackages'])
            ->getMock();

        $this->plugin
            ->expects(self::any())
            ->method('getModuleManager')
            ->willReturn($moduleManagerMock);

        $mPackage1      = $this->createPackage('magento/module1', 'magento-module');
        $mPackage2      = $this->createPackage('magento/module2', 'magento-module');
        $normalPackage  = $this->createPackage('normal/module', 'other-module');
        $lRepository    = $this->composer->getRepositoryManager()->getLocalRepository();
        $lRepository->addPackage($mPackage1);
        $lRepository->addPackage($mPackage2);
        $lRepository->addPackage($normalPackage);

        $moduleManagerMock
            ->expects(self::once())
            ->method('updateInstalledPackages')
            ->with([$mPackage1, $mPackage2, $rootPackage]);

        $this->plugin->onNewCodeEvent(new Event('event', $this->composer, $this->io));
    }

    /**
     * Given Magento Composer Installer is configured to skip repository suggestions
     * When the plugin object is activated
     * Then no suggestions will be given.
     */
    public function testSkipSuggestRepositories(): void
    {
        $rootPackage = $this->createRootPackage([
            ProjectConfig::EXTRA_WITH_SKIP_SUGGEST_KEY => true,
        ]);
        $this->composer->setPackage($rootPackage);
        $this->io
            ->expects(self::never())
            ->method('write');
        $this->plugin->activate($this->composer, $this->io);
    }

    public function testAliasPackagesAreFilteredOut(): void
    {
        $this->composer->setPackage($this->createRootPackage());
        $this->plugin->activate($this->composer, $this->io);
        $moduleManagerMock = $this->getMockBuilder(ModuleManager::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['updateInstalledPackages'])
            ->getMock();

        $this->plugin
            ->expects(self::any())
            ->method('getModuleManager')
            ->willReturn($moduleManagerMock);

        $mPackage   = $this->createPackage('magento/module1', 'magento-module');
        $aPackage   = new AliasPackage($mPackage, '99999999-dev', '1.0.x-dev');

        $lRepository    = $this->composer->getRepositoryManager()->getLocalRepository();
        $lRepository->addPackage($mPackage);
        $lRepository->addPackage($aPackage);

        $moduleManagerMock
            ->expects(self::once())
            ->method('updateInstalledPackages')
            ->with([$mPackage]);

        $this->plugin->onNewCodeEvent(new Event('event', $this->composer, $this->io));
    }

    private function createRootPackage(array $extra = [], ?string $type = null): RootPackage
    {
        $package = new RootPackage('root/package', '1.0.0', 'root/package');

        if ($type) {
            $package->setType($type);
        }

        $extra['magento-root-dir'] = vfsStream::url('root/htdocs');
        $package->setExtra($extra);
        return $package;
    }

    private function createPackage(string $name, string $type): Package
    {
        $package = new Package($name, '1.0.0', $name);
        $package->setType($type);
        return $package;
    }
}

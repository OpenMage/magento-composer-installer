<?php

namespace MagentoHackathon\Composer\Magento;

use Composer\Installer;
use Composer\Package\AliasPackage;
use Composer\Script\Event;
use Composer\Installer\PackageEvent;
use Exception;
use FilesystemIterator;
use MagentoHackathon\Composer\Helper;
use MagentoHackathon\Composer\Magento\Event\EventManager;
use MagentoHackathon\Composer\Magento\Event\PackageDeployEvent;
use MagentoHackathon\Composer\Magento\Factory\DeploystrategyFactory;
use MagentoHackathon\Composer\Magento\Factory\EntryFactory;
use MagentoHackathon\Composer\Magento\Factory\ParserFactory;
use MagentoHackathon\Composer\Magento\Factory\PathTranslationParserFactory;
use MagentoHackathon\Composer\Magento\Patcher\Bootstrap;
use MagentoHackathon\Composer\Magento\Repository\InstalledPackageFileSystemRepository;
use MagentoHackathon\Composer\Magento\UnInstallStrategy\UnInstallStrategy;
use MagentoHackathon\Composer\Magento\Factory\InstallStrategyFactory;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Composer\Composer;
use Composer\IO\IOInterface;
use Composer\Package\PackageInterface;
use Composer\Plugin\PluginInterface;
use Composer\EventDispatcher\EventSubscriberInterface;
use Composer\Script\ScriptEvents;
use Composer\Util\Filesystem;
use SplFileInfo;
use Symfony\Component\Process\Process;
use Composer\DependencyResolver\Operation\UpdateOperation;

/**
 * @see PluginTest
 */
class Plugin implements PluginInterface, EventSubscriberInterface
{
    /**
     * The type of packages this plugin supports
     */
    public const PACKAGE_TYPE = 'magento-module';

    public const VENDOR_DIR_KEY = 'vendor-dir';

    public const BIN_DIR_KEY = 'bin-dir';

    public const THESEER_AUTOLOAD_EXEC_BIN_PATH = '/phpab';

    public const THESEER_AUTOLOAD_EXEC_REL_PATH = '/theseer/autoload/composer/bin/phpab';

    protected IOInterface $io;

    protected ProjectConfig $config;

    protected DeployManager $deployManager;

    protected Composer $composer;

    protected Filesystem $filesystem;

    protected EntryFactory $entryFactory;

    private ?EventManager $eventManager = null;

    private ?ModuleManager $moduleManager = null;

    /**
     * init the DeployManager
     */
    protected function initDeployManager(Composer $composer, IOInterface $io, EventManager $eventManager): void
    {
        $this->deployManager = new DeployManager($eventManager);
        $this->deployManager->setSortPriority($this->getSortPriority($composer));

        $this->applyEvents($eventManager);
    }

    protected function applyEvents(EventManager $eventManager): void
    {

        if ($this->config->hasAutoAppendGitignore()) {
            $gitIgnoreLocation = sprintf('%s/.gitignore', $this->config->getMagentoRootDir());
            $gitIgnore = new GitIgnoreListener(new GitIgnore($gitIgnoreLocation));

            $eventManager->listen('post-package-deploy', $gitIgnore->addNewInstalledFiles(...));
            $eventManager->listen('post-package-uninstall', $gitIgnore->removeUnInstalledFiles(...));
        }

        $io = $this->io;
        if ($this->io->isDebug()) {
            $eventManager->listen('pre-package-deploy', function (PackageDeployEvent $event) use ($io): void {
                $io->write('Start magento deploy for ' . $event->getDeployEntry()->getPackageName());
            });
        }
    }

    /**
     * get Sort Priority from extra Config
     */
    private function getSortPriority(Composer $composer): array
    {
        /** @var array<string, null|non-empty-array> $extra */
        $extra = $composer->getPackage()->getExtra();

        return $extra[ProjectConfig::SORT_PRIORITY_KEY] ?? [];
    }

    /**
     * Apply plugin modifications to composer
     */
    public function activate(Composer $composer, IOInterface $io): void
    {
        $this->io = $io;
        $this->composer = $composer;

        $this->filesystem = new Filesystem();
        $this->config = new ProjectConfig($composer->getPackage()->getExtra(), $composer->getConfig()->all());

        if (!$this->config->skipSuggestComposerRepositories()) {
            $this->suggestComposerRepositories();
        }

        $this->entryFactory = new EntryFactory(
            $this->config,
            new DeploystrategyFactory($this->config),
            new PathTranslationParserFactory(new ParserFactory($this->config), $this->config),
        );

        $this->initDeployManager($composer, $io, $this->getEventManager());
        $this->writeDebug('activate magento plugin');
    }

    /**
     * Deactivate plugin
     */
    public function deactivate(Composer $composer, IOInterface $io) {}

    /**
     * Uninstall plugin
     */
    public function uninstall(Composer $composer, IOInterface $io) {}

    /**
     * Returns an array of event names this subscriber wants to listen to.
     *
     * The array keys are event names and the value can be:
     *
     * * The method name to call (priority defaults to 0)
     * * An array composed of the method name to call and the priority
     * * An array of arrays composed of the method names to call and respective
     *   priorities, or 0 if unset
     *
     * For instance:
     *
     * * array('eventName' => 'methodName')
     * * array('eventName' => array('methodName', $priority))
     * * array('eventName' => array(array('methodName1', $priority), array('methodName2'))
     *
     * @return array The event names to listen to
     */
    public static function getSubscribedEvents(): array
    {
        return [
            Installer\PackageEvents::PRE_PACKAGE_UPDATE => [
                ['onPackageUpdate', 0],
            ],
            ScriptEvents::POST_INSTALL_CMD => [
                ['onNewCodeEvent', 0],
            ],
            ScriptEvents::POST_UPDATE_CMD  => [
                ['onNewCodeEvent', 0],
            ],
        ];
    }

    /**
     * event listener is named this way, as it listens for events leading to changed code files
     */
    public function onNewCodeEvent(Event $event): void
    {

        $magentoModules = array_filter(
            $this->composer->getRepositoryManager()->getLocalRepository()->getPackages(),
            function (PackageInterface $package): bool {
                $packageTypeToMatch = static::PACKAGE_TYPE;
                if ($package instanceof AliasPackage) {
                    return false;
                }
                return $package->getType() === $packageTypeToMatch;
            },
        );

        if ($this->composer->getPackage()->getType() === static::PACKAGE_TYPE
            && $this->config->getIncludeRootPackage()
        ) {
            $magentoModules[] = $this->composer->getPackage();
        }

        /** @var string $vendorDir */
        $vendorDir = $this->composer->getConfig()->get(self::VENDOR_DIR_KEY);
        $vendorDir = rtrim($vendorDir, '/');

        Helper::initMagentoRootDir(
            $this->config,
            $this->io,
            $this->filesystem,
            $vendorDir,
        );

        if ($event->isDevMode()) {
            $this->config->setDevMode();
        }

        $this->applyEvents($this->getEventManager());

        if (in_array('--redeploy', $event->getArguments())) {
            $this->writeDebug('remove all deployed modules');
            $this->getModuleManager()->updateInstalledPackages([]);
        }
        $this->writeDebug('start OpenMage module deploy via moduleManager');
        $magentoModules = array_values($magentoModules);
        $this->getModuleManager()->updateInstalledPackages($magentoModules);
        $this->deployLibraries();

        $patcher = Bootstrap::fromConfig($this->config);
        $patcher->setIo($this->io);
        try {
            $patcher->patch();
        } catch (\DomainException $e) {
            $this->io->write('<comment>' . $e->getMessage() . '</comment>');
        }
    }

    /**
     * @throws Exception
     */
    public function onPackageUpdate(PackageEvent $event): void
    {
        /** @var UpdateOperation $operation */
        $operation = $event->getOperation();
        if (
            $operation->getInitialPackage() &&
            $operation->getInitialPackage()->getName() === 'openmage/magento-composer-installer'
        ) {
            throw new Exception(
                'Dont update the "openmage/magento-composer-installer" with active plugins.'
                . PHP_EOL .
                'Consult the documentation on how to update the Installer' . PHP_EOL .
                'https://github.com/Cotya/magento-composer-installer#update-the-installer' . PHP_EOL,
            );
        }
    }

    /**
     * test configured repositories and give message about adding recommended ones
     */
    protected function suggestComposerRepositories(): void
    {
        $foundFiregento = false;

        foreach ($this->config->getComposerRepositories() as $repository) {
            if (!isset($repository['type']) || $repository['type'] !== 'composer') {
                continue;
            }
            if (str_contains($repository['url'], 'packages.firegento.com')) {
                $foundFiregento = true;
            }
        };
        $message1 = '<comment>you may want to add the %s repository to composer.</comment>';
        $message2 = '<comment>add it with:</comment> composer.phar config -g repositories.%s composer %s';
        if (!$foundFiregento) {
            $this->io->write(sprintf($message1, 'packages.firegento.com'));
            $this->io->write(sprintf($message2, 'firegento', 'https://packages.firegento.com'));
        }
    }

    /**
     * deploy Libraries
     */
    protected function deployLibraries(): void
    {
        $packages = $this->composer->getRepositoryManager()->getLocalRepository()->getPackages();
        $autoloadDirectories = [];

        $libraryPath = $this->config->getLibraryPath();

        if (!is_string($libraryPath)) {
            $this->writeDebug('jump over deployLibraries as no OpenMage libraryPath is set');
            return;
        }

        /** @var string $vendorDir */
        $vendorDir = $this->composer->getConfig()->get(self::VENDOR_DIR_KEY);
        $vendorDir = rtrim($vendorDir, '/');

        $this->filesystem->removeDirectory($libraryPath);
        $this->filesystem->ensureDirectoryExists($libraryPath);

        foreach ($packages as $package) {
            /** @var PackageInterface $package */
            $packageConfig = $this->config->getLibraryConfigByPackagename($package->getName());
            if ($packageConfig === null) {
                continue;
            }
            $packageConfig['autoload'] ??= ['/'];
            foreach ($packageConfig['autoload'] as $path) {
                $autoloadDirectories[] = $libraryPath . '/' . $package->getName() . '/' . $path;
            }
            $this->writeDebug(sprintf('Magento deployLibraries executed for %s', $package->getName()));

            $libraryTargetPath = $libraryPath . '/' . $package->getName();
            $this->filesystem->removeDirectory($libraryTargetPath);
            $this->filesystem->ensureDirectoryExists($libraryTargetPath);
            $this->copyRecursive($vendorDir . '/' . $package->getPrettyName(), $libraryTargetPath);
        }

        if (false !== ($executable = $this->getTheseerAutoloadExecutable())) {
            $this->writeDebug('Magento deployLibraries executes autoload generator');

            $params = $this->getTheseerAutoloadParams($libraryPath, $autoloadDirectories);

            $process = new Process([$executable, $params]);
            $process->run();
        }
    }

    /**
     * return the autoload generator binary path or false if not found
     */
    protected function getTheseerAutoloadExecutable(): false|string
    {
        /** @var string $executable */
        $executable = $this->composer->getConfig()->get(self::BIN_DIR_KEY);
        $executable .= self::THESEER_AUTOLOAD_EXEC_BIN_PATH;

        if (!file_exists($executable)) {
            /** @var string $executable */
            $executable = $this->composer->getConfig()->get(self::VENDOR_DIR_KEY);
            $executable .= self::THESEER_AUTOLOAD_EXEC_REL_PATH;
        }

        if (!file_exists($executable)) {
            $this->writeDebug(
                'Magento deployLibraries autoload generator not available, you should require "theseer/autoload"',
                $executable,
            );

            return false;
        }

        return $executable;
    }

    /**
     * get Theseer Autoload Generator Params
     */
    protected function getTheseerAutoloadParams(string $libraryPath, array $autoloadDirectories): string
    {
        // @todo  --blacklist 'test\\\\*'
        return " -b {$libraryPath} -o {$libraryPath}/autoload.php  " . implode(' ', $autoloadDirectories);
    }

    /**
     * Copy then delete is a non-atomic version of {@link rename}.
     *
     * Some systems can't rename and also don't have proc_open,
     * which requires this solution.
     *
     * copied from \Composer\Util\Filesystem::copyThenRemove and removed the remove part
     */
    protected function copyRecursive(string $source, string $target): void
    {
        $it = new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS);
        $ri = new RecursiveIteratorIterator($it, RecursiveIteratorIterator::SELF_FIRST);
        $this->filesystem->ensureDirectoryExists($target);

        /** @var SplFileInfo $file */
        foreach ($ri as $file) {
            $targetPath = $target . DIRECTORY_SEPARATOR . $ri->getSubPathName();
            if ($file->isDir()) {
                $this->filesystem->ensureDirectoryExists($targetPath);
            } else {
                copy($file->getPathname(), $targetPath);
            }
        }
    }

    /**
     * print Debug Message
     */
    private function writeDebug(string $message, mixed $varDump = null): void
    {
        if ($this->io->isDebug()) {
            $this->io->write($message);

            if (!is_null($varDump)) {
                var_dump($varDump);
            }
        }
    }

    public function getPackageInstallPath(PackageInterface $package): string
    {
        /** @var string $vendorDir */
        $vendorDir = $this->composer->getConfig()->get('vendor-dir');
        $vendorDir = realpath(rtrim($vendorDir, '/'));
        return sprintf('%s/%s', $vendorDir, $package->getPrettyName());
    }

    protected function getEventManager(): EventManager
    {
        $this->eventManager ??= new EventManager();

        return $this->eventManager;
    }

    protected function getModuleManager(): ModuleManager
    {
        /** @var string $vendorDir */
        $vendorDir = $this->composer->getConfig()->get(self::VENDOR_DIR_KEY);
        $vendorDir = rtrim($vendorDir, '/');

        $this->moduleManager ??= new ModuleManager(
            new InstalledPackageFileSystemRepository(
                $vendorDir . '/installed.json',
                new InstalledPackageDumper(),
            ),
            $this->getEventManager(),
            $this->config,
            new UnInstallStrategy($this->filesystem, $this->config->getMagentoRootDir()),
            new InstallStrategyFactory($this->config, new ParserFactory($this->config)),
        );

        return $this->moduleManager;
    }
}

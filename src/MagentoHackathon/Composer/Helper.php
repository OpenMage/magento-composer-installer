<?php

namespace MagentoHackathon\Composer;

use Composer\IO\IOInterface;
use Composer\Util\Filesystem;
use Eloquent\Composer\Configuration\ConfigurationReader;
use Exception;
use InvalidArgumentException;
use MagentoHackathon\Composer\Magento\ProjectConfig;
use SplFileInfo;

/**
 * @see \MagentoHackathon\Composer\HelperTest
 */
class Helper
{
    protected SplFileInfo $projectRoot;

    protected ProjectConfig $magentoProjectConfig;

    public function __construct(SplFileInfo $projectRoot)
    {
        if (!file_exists($projectRoot->getPathname() . '/composer.json')) {
            throw new InvalidArgumentException('no composer.json found in project root');
        }
        $this->projectRoot = $projectRoot;

        $reader = new ConfigurationReader();
        $composerJsonObject = $reader->read($this->projectRoot . '/composer.json');
        $this->magentoProjectConfig = new ProjectConfig(
            (array) $composerJsonObject->extra(),
            (array) $composerJsonObject,
        );
    }

    public function getVendorDirectory(): SplFileInfo
    {
        /*
        $reader = new \Eloquent\Composer\Configuration\ConfigurationReader;
        $composerJsonObject = $reader->read($this->projectRoot.'/composer.json');
        return $composerJsonObject->vendorName();
        */
        return new SplFileInfo($this->projectRoot . '/vendor');
    }

    public function getInstalledPackages(): ?array
    {
        /** @var null|array $installed */
        $installed = json_decode((string) file_get_contents(
            $this->getVendorDirectory()->getPathname() . '/composer/installed.json',
        ), true);

        return $installed['packages'] ?? $installed;
    }

    public function getMagentoProjectConfig(): ProjectConfig
    {
        return $this->magentoProjectConfig;
    }

    public function getPackageByName(string $name): ?array
    {
        $result = null;

        $packages = $this->getInstalledPackages();
        if (is_array($packages)) {
            foreach ($packages as $package) {
                if ($package['name'] == $name) {
                    $result = $package;
                    break;
                }
            }
        }

        return $result;
    }

    /**
     * @throws Exception
     */
    public static function initMagentoRootDir(
        ProjectConfig $projectConfig,
        IOInterface $io,
        Filesystem $filesystem,
        ?string $vendorDir = null
    ): void {
        if (false === $projectConfig->hasMagentoRootDir()) {
            /** @var string $root */
            $root = $io->ask(
                sprintf('please define your OpenMage root dir [%s]', ProjectConfig::DEFAULT_MAGENTO_ROOT_DIR),
                ProjectConfig::DEFAULT_MAGENTO_ROOT_DIR,
            );
            $projectConfig->setMagentoRootDir($root);
        }

        $magentoRootDirPath = $projectConfig->getMagentoRootDir();
        $magentoRootDir = new SplFileInfo($magentoRootDirPath);

        if (!is_dir($magentoRootDirPath)
            && $io->askConfirmation(
                'OpenMage root dir "' . $magentoRootDirPath . '" missing! create now? [Y,n] ',
            )
        ) {
            $filesystem->ensureDirectoryExists($magentoRootDir);
            $io->write('OpenMage root dir "' . $magentoRootDirPath . '" created');
        }
    }

    /**
     * join 2 paths
     *
     * @param non-empty-string $path1
     * @param non-empty-string $path2
     */
    public static function joinPath(
        string $path1,
        string $path2,
        string $delimiter,
        bool $prependDelimiter = false,
        string $additionalPrefix = ''
    ): string {
        $prefix = $additionalPrefix . $prependDelimiter ? $delimiter : '';

        return $prefix . implode(
            $delimiter,
            [
                explode($path1, $delimiter),
                explode($path2, $delimiter),
            ],
        );
    }

    /**
     * @param non-empty-string $path1
     * @param non-empty-string $path2
     */
    public static function joinFilePath(string $path1, string $path2): string
    {
        return self::joinPath($path1, $path2, DIRECTORY_SEPARATOR, true);
    }
}

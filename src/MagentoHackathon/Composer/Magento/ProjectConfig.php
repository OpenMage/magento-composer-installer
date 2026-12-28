<?php

/**
 *
 *
 *
 *
 */

namespace MagentoHackathon\Composer\Magento;

use Composer\Factory;
use Composer\Json\JsonFile;
use Composer\Json\JsonManipulator;
use Exception;

class ProjectConfig
{
    // Config Keys
    public const EXTRA_KEY = 'extra';

    public const SORT_PRIORITY_KEY = 'magento-deploy-sort-priority';

    public const MAGENTO_ROOT_DIR_KEY = 'magento-root-dir';

    public const MAGENTO_PROJECT_KEY = 'magento-project';

    public const MAGENTO_DEPLOY_STRATEGY_KEY = 'magento-deploystrategy';
    public const MAGENTO_DEPLOY_STRATEGY_OVERWRITE_KEY = 'magento-deploystrategy-overwrite';
    public const MAGENTO_MAP_OVERWRITE_KEY = 'magento-map-overwrite';
    public const MAGENTO_DEPLOY_IGNORE_KEY = 'magento-deploy-ignore';

    public const MAGENTO_FORCE_KEY = 'magento-force';

    public const AUTO_APPEND_GITIGNORE_KEY = 'auto-append-gitignore';

    public const PATH_MAPPINGS_TRANSLATIONS_KEY = 'path-mapping-translations';

    public const INCLUDE_ROOT_PACKAGE_KEY = 'include-root-package';

    // Default Values
    public const DEFAULT_MAGENTO_ROOT_DIR = 'root';

    public const EXTRA_WITH_BOOTSTRAP_PATCH_KEY = 'with-bootstrap-patch';

    public const EXTRA_WITH_SKIP_SUGGEST_KEY = 'skip-suggest-repositories';

    public const EXTRA_DEV_MODE_APPEND = '-dev';

    protected ?string $libraryPath = null;
    protected array $libraryPackages;
    protected array $extra;
    protected array $composerConfig;

    protected bool $isDevMode;

    public function __construct(array $extra, array $composerConfig)
    {
        $this->extra = $extra;
        $this->composerConfig = $composerConfig;

        $this->isDevMode = false;

        $projectConfig = $this->fetchVarFromConfigArray($this->extra, self::MAGENTO_PROJECT_KEY);
        if (is_array($projectConfig)) {
            $this->applyMagentoConfig($projectConfig);
        }
    }

    protected function fetchVarFromConfigArray(array $array, int|string $key, mixed $default = null): mixed
    {
        $result = $default;

        if ($this->isDevMode && isset($array[$key . self::EXTRA_DEV_MODE_APPEND])) {
            $result = $array[$key . self::EXTRA_DEV_MODE_APPEND];
        } elseif (isset($array[$key])) {
            $result = $array[$key];
        }

        return $result;
    }

    protected function fetchVarFromExtraConfig(string $key, mixed $default = null): mixed
    {
        $var = $this->fetchVarFromConfigArray($this->extra, $key, $default);
        return $var;
    }

    protected function applyMagentoConfig(array $config): void
    {
        /** @var string $libPath */
        $libPath = $this->fetchVarFromConfigArray($config, 'libraryPath');
        $this->libraryPath = $libPath;

        /** @var array $libs */
        $libs = $this->fetchVarFromConfigArray($config, 'libraries');
        $this->libraryPackages = $libs;
    }

    public function getLibraryPath(): ?string
    {
        return $this->libraryPath;
    }

    public function getLibraryConfigByPackagename(string $packagename): ?array
    {
        /** @var null|array $config */
        $config = $this->fetchVarFromConfigArray($this->libraryPackages, $packagename);
        return $config;
    }

    public function getMagentoRootDir(): string
    {
        /** @var string $config */
        $config = $this->fetchVarFromExtraConfig(
            self::MAGENTO_ROOT_DIR_KEY,
            self::DEFAULT_MAGENTO_ROOT_DIR,
        );
        return rtrim(trim($config), DIRECTORY_SEPARATOR);
    }

    /**
     * @throws Exception
     */
    public function setMagentoRootDir(string $rootDir): void
    {
        $this->updateExtraConfig(self::MAGENTO_ROOT_DIR_KEY, rtrim(trim($rootDir), DIRECTORY_SEPARATOR));
    }

    public function hasMagentoRootDir(): bool
    {
        return $this->hasExtraField(self::MAGENTO_ROOT_DIR_KEY);
    }

    public function getMagentoVarDir(): string
    {
        return $this->getMagentoRootDir() . 'var' . DIRECTORY_SEPARATOR;
    }

    /**
     * @throws Exception
     */
    public function setDeployStrategy(string $deployStrategy): void
    {
        $this->updateExtraConfig(self::MAGENTO_DEPLOY_STRATEGY_KEY, trim($deployStrategy));
    }

    public function getDeployStrategy(): string
    {
        /** @var string $deployStrategy */
        $deployStrategy = $this->fetchVarFromExtraConfig(self::MAGENTO_DEPLOY_STRATEGY_KEY);
        return trim($deployStrategy);
    }

    public function hasDeployStrategy(): bool
    {
        return $this->hasExtraField(self::MAGENTO_DEPLOY_STRATEGY_KEY);
    }

    public function getDeployStrategyOverwrite(): array
    {
        /** @var array $array */
        $array = $this->fetchVarFromExtraConfig(self::MAGENTO_DEPLOY_STRATEGY_OVERWRITE_KEY, []);
        return $this->transformArrayKeysToLowerCase($array);
    }

    public function hasDeployStrategyOverwrite(): bool
    {
        return $this->hasExtraField(self::MAGENTO_DEPLOY_STRATEGY_OVERWRITE_KEY);
    }

    public function getModuleSpecificDeployStrategy(string $packagename): string
    {
        $moduleSpecificDeployStrategies = $this->getDeployStrategyOverwrite();
        return $moduleSpecificDeployStrategies[$packagename] ?? $this->getDeployStrategy();
    }

    public function getModuleSpecificSortValue(string $packagename): int
    {
        /** @var array $sortPriorityArray */
        $sortPriorityArray = $this->fetchVarFromExtraConfig(self::SORT_PRIORITY_KEY, []);
        if (isset($sortPriorityArray[$packagename])) {
            $sortValue = $sortPriorityArray[$packagename];
        } else {
            $sortValue = 100;
            if ($this->getModuleSpecificDeployStrategy($packagename) === 'copy'
                || $this->getModuleSpecificDeployStrategy($packagename) === 'move') {
                $sortValue++;
            }
        }
        return $sortValue;
    }

    public function getMagentoDeployIgnore(): array
    {
        /** @var array $array */
        $array = $this->fetchVarFromExtraConfig(self::MAGENTO_DEPLOY_IGNORE_KEY);
        return $this->transformArrayKeysToLowerCase($array);
    }

    public function getModuleSpecificDeployIgnores(string $packagename): array
    {
        $moduleSpecificDeployIgnores = [];
        if ($this->hasMagentoDeployIgnore()) {
            $magentoDeployIgnore = $this->getMagentoDeployIgnore();
            if (isset($magentoDeployIgnore['*'])) {
                $moduleSpecificDeployIgnores = $magentoDeployIgnore['*'];
            }
            if (isset($magentoDeployIgnore[$packagename])) {
                $moduleSpecificDeployIgnores = array_merge(
                    $moduleSpecificDeployIgnores,
                    $magentoDeployIgnore[$packagename],
                );
            }
        }
        return $moduleSpecificDeployIgnores;
    }

    public function hasMagentoDeployIgnore(): bool
    {
        return $this->hasExtraField(self::MAGENTO_DEPLOY_IGNORE_KEY);
    }

    public function setMagentoForce(string $magentoForce): void
    {
        $this->updateExtraConfig(self::MAGENTO_FORCE_KEY, trim($magentoForce));
    }

    public function getMagentoForce(): bool
    {
        return (bool) $this->fetchVarFromExtraConfig(self::MAGENTO_FORCE_KEY);
    }

    public function hasMagentoForce(): bool
    {
        return $this->hasExtraField(self::MAGENTO_FORCE_KEY);
    }

    public function getMagentoForceByPackageName(string $packagename): bool
    {
        return $this->getMagentoForce();
    }

    public function hasAutoAppendGitignore(): bool
    {
        return $this->hasExtraField(self::AUTO_APPEND_GITIGNORE_KEY);
    }

    public function getPathMappingTranslations(): array
    {
        return (array) $this->fetchVarFromExtraConfig(self::PATH_MAPPINGS_TRANSLATIONS_KEY);
    }

    public function hasPathMappingTranslations(): bool
    {
        return $this->hasExtraField(self::PATH_MAPPINGS_TRANSLATIONS_KEY);
    }

    public function getMagentoDeployOverwrite(): array
    {
        /** @var array $array */
        $array = $this->fetchVarFromExtraConfig(self::MAGENTO_DEPLOY_STRATEGY_OVERWRITE_KEY);
        return $this->transformArrayKeysToLowerCase($array);
    }

    public function getMagentoMapOverwrite(): array
    {
        return $this->transformArrayKeysToLowerCase(
            (array) $this->fetchVarFromExtraConfig(self::MAGENTO_MAP_OVERWRITE_KEY),
        );
    }

    protected function hasExtraField(string $key): bool
    {
        return !is_null($this->fetchVarFromExtraConfig($key));
    }

    /**
     * @throws Exception
     */
    protected function updateExtraConfig(string $key, array|string $value): void
    {
        $this->extra[$key] = $value;
        $this->updateExtraJson();
    }

    /**
     * @throws Exception
     */
    protected function updateExtraJson(): void
    {
        $composerFile = Factory::getComposerFile();

        if (!file_exists($composerFile) && !file_put_contents($composerFile, "{\n}\n")) {
            throw new Exception(sprintf('%s could not be created', $composerFile));
        }

        if (!is_readable($composerFile)) {
            throw new Exception(sprintf('%s is not readable', $composerFile));
        }

        if (!is_writable($composerFile)) {
            throw new Exception(sprintf('%s is not writable', $composerFile));
        }

        $json = new JsonFile($composerFile);
        /** @var array $composer */
        $composer = $json->read();

        $baseExtra = array_key_exists(self::EXTRA_KEY, $composer)
            ? $composer[self::EXTRA_KEY]
            : [];

        if (!$this->updateFileCleanly($json, $this->extra, self::EXTRA_KEY)) {
            foreach ($this->extra as $key => $value) {
                $baseExtra[$key] = $value;
            }

            $composer[self::EXTRA_KEY] = $baseExtra;
            $json->write($composer);
        }
    }

    private function updateFileCleanly(JsonFile $json, array $new, string $rootKey): bool
    {
        $contents = file_get_contents($json->getPath());
        $manipulator = new JsonManipulator((string) $contents);

        foreach ($new as $childKey => $childValue) {
            if (!$manipulator->addProperty($rootKey . '.' . $childKey, $childValue)) {
                return false;
            }
        }

        file_put_contents($json->getPath(), $manipulator->getContents());

        return true;
    }

    public function transformArrayKeysToLowerCase(array $array): array
    {
        return array_change_key_case($array, CASE_LOWER);
    }

    public function getComposerRepositories(): array
    {
        /** @var array $result */
        $result = $this->fetchVarFromConfigArray($this->composerConfig, 'repositories', []);
        return $result;
    }

    /**
     * Get Composer vendor directory
     */
    public function getVendorDir(): string
    {
        /** @var string $result */
        $result = $this->fetchVarFromConfigArray(
            $this->composerConfig['config'] ?? [],
            'vendor-dir',
            getcwd() . '/vendor',
        );
        return $result;
    }

    public function mustApplyBootstrapPatch(): bool
    {
        return (bool) $this->fetchVarFromExtraConfig(self::EXTRA_WITH_BOOTSTRAP_PATCH_KEY, true);
    }

    public function skipSuggestComposerRepositories(): bool
    {
        return (bool) $this->fetchVarFromExtraConfig(self::EXTRA_WITH_SKIP_SUGGEST_KEY, false);
    }

    public function setIncludeRootPackage(string $includeRootPackage): void
    {
        $this->updateExtraConfig(self::INCLUDE_ROOT_PACKAGE_KEY, trim($includeRootPackage));
    }

    public function getIncludeRootPackage(): bool
    {
        return (bool) $this->fetchVarFromExtraConfig(self::INCLUDE_ROOT_PACKAGE_KEY);
    }

    /**
     * Get dev mode
     */
    public function isDevMode(): bool
    {
        return $this->isDevMode;
    }

    /**
     * Dev mode
     */
    public function setDevMode(): void
    {
        $this->isDevMode = true;
    }

    /**
     * No dev mode
     */
    public function setNoDevMode(): void
    {
        $this->isDevMode = false;
    }
}

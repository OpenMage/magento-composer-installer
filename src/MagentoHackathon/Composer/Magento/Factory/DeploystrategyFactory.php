<?php

namespace MagentoHackathon\Composer\Magento\Factory;

use Composer\Package\PackageInterface;
use MagentoHackathon\Composer\Magento\Deploystrategy\AbsoluteSymlink;
use MagentoHackathon\Composer\Magento\Deploystrategy\Copy;
use MagentoHackathon\Composer\Magento\Deploystrategy\Link;
use MagentoHackathon\Composer\Magento\Deploystrategy\None;
use MagentoHackathon\Composer\Magento\Deploystrategy\Symlink;
use MagentoHackathon\Composer\Magento\ProjectConfig;
use MagentoHackathon\Composer\Magento\Deploystrategy\DeploystrategyAbstract;

/**
 * Class DeploystrategyFactory
 * @package MagentoHackathon\Composer\Magento\Deploystrategy
 * @see DeploystrategyFactoryTest
 */
class DeploystrategyFactory
{
    /**
     * @var array<string, string>
     */
    protected static array $strategies = [
        'copy'            => Copy::class,
        'symlink'         => Symlink::class,
        'absoluteSymlink' => AbsoluteSymlink::class,
        'link'            => Link::class,
        'none'            => None::class,
    ];

    public function __construct(
        protected ProjectConfig $config,
    ) {}

    public function make(PackageInterface $package, string $packageSourcePath): DeploystrategyAbstract
    {
        $strategyName = $this->config->getDeployStrategy();
        if ($this->config->hasDeployStrategyOverwrite()) {
            $moduleSpecificDeployStrategies = $this->config->getDeployStrategyOverwrite();

            if (isset($moduleSpecificDeployStrategies[$package->getName()])) {
                $strategyName = $moduleSpecificDeployStrategies[$package->getName()];
            }
        }

        if (!isset(static::$strategies[$strategyName])) {
            $className = static::$strategies['symlink'];
        } else {
            $className = static::$strategies[$strategyName];
        }

        /** @var DeploystrategyAbstract $strategy */
        $strategy = new $className($packageSourcePath, realpath($this->config->getMagentoRootDir()));
        $strategy->setIgnoredMappings($this->config->getModuleSpecificDeployIgnores($package->getName()));
        $strategy->setIsForced($this->config->getMagentoForceByPackageName($package->getName()));
        return $strategy;
    }
}

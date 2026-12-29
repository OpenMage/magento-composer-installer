<?php

namespace MagentoHackathon\Composer\Magento\Factory;

use Composer\Package\PackageInterface;
use MagentoHackathon\Composer\Magento\Deploystrategy\DeploystrategyAbstract;
use MagentoHackathon\Composer\Magento\ProjectConfig;

/**
 * Class InstallStrategyFactory
 * @package MagentoHackathon\Composer\Magento\Deploystrategy
 */
class InstallStrategyFactory
{
    public function __construct(
        protected ProjectConfig $config,
        protected ParserFactoryInterface $parserFactory,
    ) {}

    public function make(PackageInterface $package, string $packageSourcePath): DeploystrategyAbstract
    {
        $strategyName = $this->config->getModuleSpecificDeployStrategy($package->getName());

        $ns = '\MagentoHackathon\Composer\Magento\Deploystrategy\\';
        $className = $ns . ucfirst($strategyName);
        if (!class_exists($className)) {
            $className  = $ns . 'Symlink';
        }

        /** @var DeploystrategyAbstract $strategy */
        $strategy = new $className($packageSourcePath, realpath($this->config->getMagentoRootDir()));
        $strategy->setIgnoredMappings($this->config->getModuleSpecificDeployIgnores($package->getName()));
        $strategy->setIsForced($this->config->getMagentoForceByPackageName($package->getName()));

        $mappingParser = $this->parserFactory->make($package, $packageSourcePath);
        $strategy->setMappings($mappingParser->getMappings());

        return $strategy;
    }
}

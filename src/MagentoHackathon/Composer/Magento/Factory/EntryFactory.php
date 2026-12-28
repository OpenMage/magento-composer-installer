<?php

namespace MagentoHackathon\Composer\Magento\Factory;

use Composer\Package\PackageInterface;
use ErrorException;
use MagentoHackathon\Composer\Magento\Deploy\Manager\Entry;
use MagentoHackathon\Composer\Magento\ProjectConfig;

/**
 * Class EntryFactory
 * @package MagentoHackathon\Composer\Magento\Deploy\Manager
 * @author  Aydin Hassan <aydin@hotmail.co.uk>
 * @see EntryFactoryTest
 */
class EntryFactory
{
    public function __construct(
        protected ProjectConfig $config,
        protected DeploystrategyFactory $deploystrategyFactory,
        protected ParserFactoryInterface $parserFactory,
    ) {}

    /**
     * @throws ErrorException
     */
    public function make(PackageInterface $package, string $packageSourceDirectory): Entry
    {
        $entry = new Entry();
        $entry->setPackageName($package->getName());

        $strategy       = $this->deploystrategyFactory->make($package, $packageSourceDirectory);
        $mappingParser  = $this->parserFactory->make($package, $packageSourceDirectory);

        $strategy->setMappings($mappingParser->getMappings());
        $entry->setDeployStrategy($strategy);

        return $entry;
    }
}

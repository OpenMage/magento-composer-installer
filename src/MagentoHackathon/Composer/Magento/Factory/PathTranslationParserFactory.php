<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\Factory;

use Composer\Package\PackageInterface;
use MagentoHackathon\Composer\Magento\Parser\Parser;
use MagentoHackathon\Composer\Magento\Parser\PathTranslationParser;
use MagentoHackathon\Composer\Magento\ProjectConfig;

/**
 * Class PathTranslationParserFactory
 * @package MagentoHackathon\Composer\Magento\Parser
 * @author  Aydin Hassan <aydin@hotmail.co.uk>
 * @see PathTranslationParserFactoryTest
 */
class PathTranslationParserFactory implements ParserFactoryInterface
{
    public function __construct(
        protected ParserFactoryInterface $parserFactory,
        protected ProjectConfig $config,
    ) {}

    public function make(PackageInterface $package, string $sourceDir): Parser
    {
        $parser = $this->parserFactory->make($package, $sourceDir);

        if ($this->config->hasPathMappingTranslations()) {
            $translations = $this->config->getPathMappingTranslations();
            return new PathTranslationParser($parser, $translations);
        }

        return $parser;
    }
}

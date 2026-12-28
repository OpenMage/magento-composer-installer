<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\Factory;

use Composer\Package\PackageInterface;
use MagentoHackathon\Composer\Magento\Parser\Parser;

/**
 * Interface ParserFactoryInterface
 * @package MagentoHackathon\Composer\Magento\Parser
 * @author  Aydin Hassan <aydin@hotmail.co.uk>
 */
interface ParserFactoryInterface
{
    public function make(PackageInterface $package, string $sourceDir): Parser;
}

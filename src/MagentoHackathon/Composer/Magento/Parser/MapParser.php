<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\Parser;

/**
 * Class MapParser
 * @package MagentoHackathon\Composer\Magento\Parser
 * @see MapParserTest
 */
class MapParser implements Parser
{
    public function __construct(
        protected array $mappings,
    ) {}

    public function getMappings(): array
    {
        return $this->mappings;
    }
}

<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\Parser;

use PHPUnit\Framework\TestCase;

/**
 * Class MapParserTest
 * @package MagentoHackathon\Composer\Magento\Parser
 */
final class MapParserTest extends TestCase
{
    public function testGetMappings(): void
    {
        $expected = [
            ['line/with/tab', 'record/one'],
            ['line/with/space', 'record/two'],
            ['line/with/space/and/tab', 'record/three'],
        ];

        $parser = new MapParser($expected);

        self::assertSame($expected, $parser->getMappings());
    }
}

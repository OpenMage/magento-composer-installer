<?php

namespace MagentoHackathon\Composer\Magento\Parser;

use PHPUnit\Framework\TestCase;

/**
 * Class MapParserTest
 * @package MagentoHackathon\Composer\Magento\Parser
 */
class MapParserTest extends TestCase
{

    public function testGetMappings()
    {
        $expected = array(
            array('line/with/tab', 'record/one'),
            array('line/with/space', 'record/two'),
            array('line/with/space/and/tab', 'record/three')
        );

        $parser = new MapParser($expected);

        $this->assertSame($expected, $parser->getMappings());
    }
}

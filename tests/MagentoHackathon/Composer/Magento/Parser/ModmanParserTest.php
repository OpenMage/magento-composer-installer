<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\Parser;

use org\bovigo\vfs\vfsStream;
use PHPUnit\Framework\TestCase;

/**
 * Class ModmanParserTest
 * @package MagentoHackathon\Composer\Magento\Parser
 */
final class ModmanParserTest extends TestCase
{
    protected function setUp(): void
    {
        $root = vfsStream::setup('root');
        vfsStream::copyFromFileSystem(realpath(__DIR__ . '/../../../../res/fixtures'), $root);
    }

    public function testGetMappings(): void
    {
        $parser = new ModmanParser(vfsStream::url('root/ModmanValid'));

        $expected = [
            ['line/with/tab', 'record/one'],
            ['line/with/space', 'record/two'],
            ['line/with/space/and/tab', 'record/three'],
            ['line/with containing/space', 'record/with containing/space'],
        ];
        self::assertSame($expected, $parser->getMappings());
    }

    public function testGetMappingsNew(): void
    {
        $parser = new ModmanParser(vfsStream::url('root/modman.new_format'));

        $expected = [
            ['line/one', 'line/one'],
            ['line/two', 'line/two'],
        ];
        self::assertSame($expected, $parser->getMappings());
    }

    public function testExceptionIsThrownIfLineMoreThan2Parts(): void
    {
        $parser = new ModmanParser(vfsStream::url('root/ModmanInvalid'));
        $this->expectException(\ErrorException::class);
        $this->expectExceptionMessage('Invalid row on line 0 has 3 parts, expected 2');
        $parser->getMappings();
    }

    public function testExceptionIsThrowIfFileNotReadable(): void
    {
        $parser = new ModmanParser(vfsStream::url('root/ModmanValid'));
        chmod(vfsStream::url('root/ModmanValid'), 0000);
        $this->expectException(\ErrorException::class);
        $this->expectExceptionMessage('modman file "vfs://root/ModmanValid" not readable');
        $parser->getMappings();
    }
}

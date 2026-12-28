<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\Factory;

use Composer\Package\Package;
use Composer\Package\RootPackage;
use MagentoHackathon\Composer\Magento\ProjectConfig;
use org\bovigo\vfs\vfsStream;
use PHPUnit\Framework\TestCase;

/**
 * Class PathTranslationParserFactoryTest
 * @package MagentoHackathon\Composer\Magento\Parser
 * @author  Aydin Hassan <aydin@hotmail.co.uk>
 */
final class PathTranslationParserFactoryTest extends TestCase
{
    public function testFactoryReturnsInstanceOfPathTranslationParserIfConfigSet(): void
    {
        vfsStream::setup('root');

        $package = new Package('module-package', '1.0.0', 'module-package');

        $extra = ['path-mapping-translations' => []];
        $config = new ProjectConfig($extra, []);

        $mockParserFactory = $this->createMock(\MagentoHackathon\Composer\Magento\Factory\ParserFactoryInterface::class);
        $mockParserFactory
            ->expects(self::once())
            ->method('make')
            ->with($package, vfsStream::url('root'))
            ->willReturn(self::createStub(\MagentoHackathon\Composer\Magento\Parser\Parser::class));

        $factory = new PathTranslationParserFactory($mockParserFactory, $config);
        $instance = $factory->make($package, vfsStream::url('root'));

        self::assertInstanceOf(\MagentoHackathon\Composer\Magento\Parser\PathTranslationParser::class, $instance);
    }

    public function testFactoryReturnsEmbeddedParserIfNoTranslationsFoundInConfig(): void
    {
        $package = new Package('module-package', '1.0.0', 'module-package');
        $config = new ProjectConfig([], []);

        $parser = self::createStub(\MagentoHackathon\Composer\Magento\Parser\Parser::class);

        $mockParserFactory = $this->createMock(\MagentoHackathon\Composer\Magento\Factory\ParserFactoryInterface::class);
        $mockParserFactory
            ->expects(self::once())
            ->method('make')
            ->with($package, vfsStream::url('root'))
            ->willReturn($parser);

        $factory = new PathTranslationParserFactory($mockParserFactory, $config);
        $instance = $factory->make($package, vfsStream::url('root'));

        self::assertSame($parser, $instance);
        self::assertNotInstanceOf(\MagentoHackathon\Composer\Magento\Parser\PathTranslationParser::class, $instance);
    }
}

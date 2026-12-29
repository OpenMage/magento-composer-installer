<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\Factory;

use Composer\Package\Package;
use MagentoHackathon\Composer\Magento\Deploystrategy\None;
use MagentoHackathon\Composer\Magento\ProjectConfig;
use org\bovigo\vfs\vfsStream;
use PHPUnit\Framework\TestCase;

/**
 * Class EntryFactoryTest
 * @package MagentoHackathon\Composer\Magento\Factory
 * @author  Aydin Hassan <aydin@hotmail.co.uk>
 */
final class EntryFactoryTest extends TestCase
{
    protected function setUp(): void
    {
        vfsStream::setup('root', null, ['vendor' => [], 'htdocs' => []]);
    }

    public function testFactoryCreatesEntry(): void
    {
        $packageSourceDir = sprintf('%s/some/package', vfsStream::url('root/vendor'));
        $package = new Package('some/package', '1.0.0', 'some/package');

        $deployStrategyFactory = $this
            ->getMockBuilder(\MagentoHackathon\Composer\Magento\Factory\DeploystrategyFactory::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['make'])
            ->getMock();

        $deployStrategy = new None('src', 'dest');

        $deployStrategyFactory
            ->expects(self::once())
            ->method('make')
            ->with($package, $packageSourceDir)
            ->willReturn($deployStrategy);

        $parser = $this->createMock(\MagentoHackathon\Composer\Magento\Parser\Parser::class);
        $parser->expects(self::once())
            ->method('getMappings')
            ->willReturn([]);

        $parserFactory = $this->createMock(\MagentoHackathon\Composer\Magento\Factory\ParserFactoryInterface::class);
        $parserFactory
            ->expects(self::once())
            ->method('make')
            ->with($package, $packageSourceDir)
            ->willReturn($parser);

        $config = new ProjectConfig([], []);
        $factory = new EntryFactory($config, $deployStrategyFactory, $parserFactory);

        $instance = $factory->make($package, $packageSourceDir);
        self::assertInstanceOf(\MagentoHackathon\Composer\Magento\Deploy\Manager\Entry::class, $instance);
    }
}

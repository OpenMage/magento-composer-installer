<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\Factory;

use Composer\Package\Package;
use MagentoHackathon\Composer\Magento\ProjectConfig;
use org\bovigo\vfs\vfsStream;
use PHPUnit\Framework\TestCase;

/**
 * Class DeploystrategyFactoryTest
 * @package MagentoHackathon\Composer\Magento\Factory
 * @author  Aydin Hassan <aydin@hotmail.co.uk>
 */
final class DeploystrategyFactoryTest extends TestCase
{
    protected function setUp(): void
    {
        vfsStream::setup('root', null, ['vendor' => [], 'htdocs' => []]);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('strategyProvider')]
    public function testCorrectDeployStrategyIsReturned(string $strategy, string $expectedClass): void
    {
        $package = new Package('some/package', '1.0.0', 'some/package');
        $config = new ProjectConfig([
            'magento-deploystrategy' => $strategy,
            'magento-root-dir' => vfsStream::url('root/htdocs'),
        ], []);
        $factory = new DeploystrategyFactory($config);
        $instance = $factory->make($package, sprintf('%s/some/package', vfsStream::url('root/vendor')));
        self::assertInstanceOf($expectedClass, $instance);
    }

    public static function strategyProvider(): array
    {
        return [
            ['copy',    \MagentoHackathon\Composer\Magento\Deploystrategy\Copy::class],
            ['symlink', \MagentoHackathon\Composer\Magento\Deploystrategy\Symlink::class],
            ['link',    \MagentoHackathon\Composer\Magento\Deploystrategy\Link::class],
            ['none',    \MagentoHackathon\Composer\Magento\Deploystrategy\None::class],
        ];
    }

    public function testSymlinkStrategyIsUsedIfConfiguredStrategyNotFound(): void
    {
        $package = new Package('some/package', '1.0.0', 'some/package');
        $config = new ProjectConfig([
            'magento-deploystrategy' => 'lolnotarealstrategy',
            'magento-root-dir' => vfsStream::url('root/htdocs'),
        ], []);
        $factory = new DeploystrategyFactory($config);

        $instance = $factory->make($package, sprintf('%s/some/package', vfsStream::url('root/vendor')));
        self::assertInstanceOf(\MagentoHackathon\Composer\Magento\Deploystrategy\Symlink::class, $instance);
    }

    public function testIndividualOverrideTakesPrecedence(): void
    {
        $package = new Package('some/package', '1.0.0', 'some/package');
        $config = new ProjectConfig([
            'magento-deploystrategy' => 'symlink',
            'magento-deploystrategy-overwrite' => ['some/package' => 'none'],
            'magento-root-dir' => vfsStream::url('root/htdocs'),
        ], []);

        $factory = new DeploystrategyFactory($config);

        $instance = $factory->make($package, sprintf('%s/some/package', vfsStream::url('root/vendor')));
        self::assertInstanceOf(\MagentoHackathon\Composer\Magento\Deploystrategy\None::class, $instance);
    }
}

/**
 * Override realpath function so we can force it to work with vfsStream
 *
 * @param string $path
 * @return string
 */
function realpath($path)
{
    return $path;
}

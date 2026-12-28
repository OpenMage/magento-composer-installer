<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\Factory;

use Composer\Package\Package;
use MagentoHackathon\Composer\Magento\ProjectConfig;
use org\bovigo\vfs\vfsStream;
use PHPUnit\Framework\TestCase;

/**
 * Class ParserFactoryTest
 * @package MagentoHackathon\Composer\Magento\Parser
 * @author  Aydin Hassan <aydin@hotmail.co.uk>
 */
final class ParserFactoryTest extends TestCase
{
    private $root;

    protected function setUp(): void
    {
        $this->root = vfsStream::setup('root');
    }

    public function testMapParserIsReturnedIfMapOverwriteFound(): void
    {
        $package = new Package('module-package', '1.0.0', 'module-package');
        $config = new ProjectConfig([
            'magento-map-overwrite' => ['module-package' => []],
        ], []);
        $factory = new ParserFactory($config);
        $instance = $factory->make($package, vfsStream::url('root'));
        self::assertInstanceOf(\MagentoHackathon\Composer\Magento\Parser\MapParser::class, $instance);
    }

    public function testMapParserIsReturnIfModuleMapFound(): void
    {

        $package = new Package('module-package', '1.0.0', 'module-package');
        $package->setExtra(['map' => []]);

        $config = new ProjectConfig([], []);
        $factory = new ParserFactory($config);
        $instance = $factory->make($package, vfsStream::url('root'));
        self::assertInstanceOf(\MagentoHackathon\Composer\Magento\Parser\MapParser::class, $instance);
    }

    public function testPackageXmlParserIsReturnedIfPackageXmlKeyIsFound(): void
    {

        vfsStream::newFile('Package.xml')->at($this->root);
        $package = new Package('module-package', '1.0.0', 'module-package');
        $package->setExtra(['package-xml' => 'Package.xml']);

        $config = new ProjectConfig([], []);
        $factory = new ParserFactory($config);
        $instance = $factory->make($package, vfsStream::url('root'));
        self::assertInstanceOf(\MagentoHackathon\Composer\Magento\Parser\PackageXmlParser::class, $instance);
    }

    public function testModmanParserIsReturnedIfModmanFileIsFound(): void
    {

        vfsStream::newFile('modman')->at($this->root);
        $package = new Package('module-package', '1.0.0', 'module-package');

        $config = new ProjectConfig([], []);
        $factory = new ParserFactory($config);
        $instance = $factory->make($package, vfsStream::url('root'));
        self::assertInstanceOf(\MagentoHackathon\Composer\Magento\Parser\ModmanParser::class, $instance);
    }

    public function testExceptionIsThrownIfNoParserConditionsAreMet(): void
    {
        $this->expectException(\ErrorException::class);
        $this->expectExceptionMessage('Unable to find deploy strategy for module: "module-package" no known mapping');

        $package = new Package('module-package', '1.0.0', 'module-package');

        $config = new ProjectConfig([], []);
        $factory = new ParserFactory($config);
        $factory->make($package, vfsStream::url('root'));
    }
}

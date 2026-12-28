<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\Parser;

use org\bovigo\vfs\vfsStream;
use PHPUnit\Framework\TestCase;

/**
 * Class PackageXmlParserTest
 * @package MagentoHackathon\Composer\Magento\Parser
 * @author Aydin Hassan <aydin@hotmail.co.uk>
 */
final class PackageXmlParserTest extends TestCase
{
    protected function setUp(): void
    {
        $root = vfsStream::setup('root');
        vfsStream::copyFromFileSystem(realpath(__DIR__ . '/../../../../res/fixtures'), $root);
    }

    public function testGetMappings(): void
    {
        $parser = new PackageXmlParser(vfsStream::url('root/PackageXmlValid.xml'));

        $expected =  [
            [
                'app/code/community/Some/Module/Block/Block.php',
                'app/code/community/Some/Module/Block/Block.php',
            ],
            [
                'app/code/community/Some/Module/Helper/Data.php',
                'app/code/community/Some/Module/Helper/Data.php',
            ],
            [
                'app/code/community/Some/Module/Model/Model.php',
                'app/code/community/Some/Module/Model/Model.php',
            ],
            [
                'app/code/community/Some/Module/etc/config.xml',
                'app/code/community/Some/Module/etc/config.xml',
            ],
            [
                'app/design/adminhtml/default/default/layout/layout.xml',
                'app/design/adminhtml/default/default/layout/layout.xml',
            ],
            [
                'app/design/adminhtml/default/default/template/module/template.phtml',
                'app/design/adminhtml/default/default/template/module/template.phtml',
            ],
            [
                'app/etc/modules/Some_Module.xml',
                'app/etc/modules/Some_Module.xml',
            ],
            [
                '.htaccess.sample',
                '.htaccess.sample',
            ],
            [
                'skin/frontend/base/default/images/somemodule/image.png',
                'skin/frontend/base/default/images/somemodule/image.png',
            ],
        ];

        self::assertSame($expected, $parser->getMappings());
    }

    public function testExceptionIsThrowIfFileNotReadable(): void
    {
        $parser = new PackageXmlParser(vfsStream::url('root/PackageXmlValid.xml'));
        chmod(vfsStream::url('root/PackageXmlValid.xml'), 0000);
        $this->expectException(\ErrorException::class);
        $this->expectExceptionMessage('Package file "vfs://root/PackageXmlValid.xml" not readable');
        $parser->getMappings();
    }

    public function testInvalidTargetTypeContinuesToProcess(): void
    {
        $parser = new PackageXmlParser(vfsStream::url('root/PackageXmlInvalidTarget.xml'));
        $expected =  [
            [
                'app/code/community/Some/Module/Block/Block.php',
                'app/code/community/Some/Module/Block/Block.php',
            ],
        ];

        self::assertSame($expected, $parser->getMappings());
    }

    public function testInvalidPathTypeContinuesToProcess(): void
    {
        $parser = new PackageXmlParser(vfsStream::url('root/PackageXmlInvalidPath.xml'));
        $expected =  [
            [
                'app/code/community/Some/Module/Block/Block.php',
                'app/code/community/Some/Module/Block/Block.php',
            ],
        ];

        self::assertSame($expected, $parser->getMappings());
    }

    public function testNestedDirMappingsDontContainDoubleSlashes(): void
    {
        $parser = new PackageXmlParser(vfsStream::url('root/PackageXmlNestedDirs.xml'));

        $expected =  [
            [
                'app/design/frontend/base/default/template/module/folder/view.phtml',
                'app/design/frontend/base/default/template/module/folder/view.phtml',
            ],
        ];

        self::assertSame($expected, $parser->getMappings());
    }
}

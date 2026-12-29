<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\Parser;

use Composer\Config;
use PHPUnit\Framework\TestCase;

/**
 * Test that path mapping translations work correctly, including different
 * prefix types (i.e. 'js/...' vs './js/...').
 */
final class PathMappingTranslationTest extends TestCase
{
    public function testTranslate(): void
    {
        $mappings = [
            ['src/app/etc/modules/Example_Name.xml',   'app/etc/modules/Example_Name.xml'],
            ['src/app/code/community/Example/Name',    'app/code/community/Example/Name'],
            ['src/skin',                               'skin/frontend/default/default/examplename'],
            ['src/js',                                 'js/examplename'],
            ['src/media/images',                       'media/examplename_images'],
            ['src2/skin',                              './skin/frontend/default/default/examplename'],
            ['src2/js',                                './js/examplename'],
            ['src2/media/images',                      './media/examplename_images'],
        ];

        $translations = [
            'js/'       =>  'public/js/',
            'media/'    =>  'public/media/',
            'skin/'     =>  'public/skin/',
        ];

        $parser = new PathTranslationParser(new MapParser($mappings), $translations);

        $expected = [
            ['src/app/etc/modules/Example_Name.xml',   'app/etc/modules/Example_Name.xml'],
            ['src/app/code/community/Example/Name',    'app/code/community/Example/Name'],
            ['src/skin',                               'public/skin/frontend/default/default/examplename'],
            ['src/js',                                 'public/js/examplename'],
            ['src/media/images',                       'public/media/examplename_images'],
            ['src2/skin',                              'public/skin/frontend/default/default/examplename'],
            ['src2/js',                                'public/js/examplename'],
            ['src2/media/images',                      'public/media/examplename_images'],
        ];

        self::assertEquals($expected, $parser->getMappings());
    }
}

<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\Regression;

use Cotya\ComposerTestFramework;
use MagentoHackathon\Composer\Magento\FullStack\FullStackTestCase;
use PHPUnit\Framework\Attributes\Group;
use SplFileInfo;
use SplTempFileObject;

final class IssueC039Test extends FullStackTestCase
{
    #[Group('regression')]
    public function testAddAndRemoveSymlinkedModule(): void
    {
        self::markTestIncomplete();
        $composer = new ComposerTestFramework\Composer\Wrapper();
        $projectDirectory = new SplFileInfo(self::getTempComposerProjectPath()->__toString());


        $artifactDirectory = new SplFileInfo(__DIR__ . '/../../../../../tests/FullStackTest/artifact');

        $testFilePath = $projectDirectory->getPathname() .
            '/build/app/design/frontend/test/default/updateFileRemove/design/test1.phtml';

        $composerJson = new SplTempFileObject();

        $json = [
            'repositories' => [
                [
                    'type' => 'artifact',
                    'url' => $artifactDirectory->getRealPath(),
                ],
                [
                    'type' => 'composer',
                    'url' => 'https://packages.firegento.com',
                ],

            ],
            'require' => [
                'magento-hackathon/magento-composer-installer' => '999.0.0',
                'magento-hackathon/magento-composer-installer-test-updatefileremove' => '1.0.0',
            ],
            'config' => [
                'allow-plugins' => [
                    'magento-hackathon/magento-composer-installer' => true,
                ],
            ],
            'extra' => [
                'magento-deploysttrategy' => 'symlink',
                'magento-root-dir' => './build',
            ],
        ];

        $composerJson->fwrite(json_encode($json, JSON_PRETTY_PRINT));
        $composer->install($projectDirectory, $composerJson);
        self::assertFileExists($testFilePath);



        $composerJson = new SplTempFileObject();
        $json = [
            'repositories' => [
                [
                    'type' => 'artifact',
                    'url' => $artifactDirectory->getRealPath(),
                ],
                [
                    'type' => 'composer',
                    'url' => 'https://packages.firegento.com',
                ],
            ],
            'require' => [
                'magento-hackathon/magento-composer-installer' => '*',
            ],
            'config' => [
                'allow-plugins' => [
                    'magento-hackathon/magento-composer-installer' => true,
                ],
            ],
            'extra' => [
                'magento-deploysttrategy' => 'symlink',
                'magento-root-dir' => './build',
            ],
        ];

        $composerJson->fwrite(json_encode($json, JSON_PRETTY_PRINT));
        $composer->update($projectDirectory, $composerJson);

        self::assertFileDoesNotExist($testFilePath);
        self::assertFalse(is_link($testFilePath), 'There is still a link');
    }
}

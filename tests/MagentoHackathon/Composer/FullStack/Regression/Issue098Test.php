<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\Regression;

use Cotya\ComposerTestFramework;
use MagentoHackathon\Composer\Magento\FullStack\FullStackTestCase;
use PHPUnit\Framework\Attributes\Group;
use SplFileInfo;
use SplTempFileObject;

final class Issue098Test extends FullStackTestCase
{
    #[Group('regression')]
    public function testDeployOfEarlierInstalledPackages(): void
    {
        self::markTestIncomplete();
        $composer = new ComposerTestFramework\Composer\Wrapper();
        $projectDirectory = new SplFileInfo(self::getTempComposerProjectPath()->__toString());


        $path = str_replace('\\', '/', __DIR__);
        $artifactDirectory = new SplFileInfo($path . '/../../../../../tests/FullStackTest/artifact');


        $composerJson = new SplTempFileObject();

        $artifactDirectory->getRealPath();

        $json = [
            'repositories' => [
                [
                    'type' => 'artifact',
                    'url' => $artifactDirectory->getRealPath(),
                ],
            ],
            'require' => [
                'magento-hackathon/magento-composer-installer-test-sort1' => '1.0.0',
            ],
            'config' => [
                'allow-plugins' => [
                    'magento-hackathon/magento-composer-installer' => true,
                ],
            ],
            'extra' => [
                'magento-deploysttrategy' => 'copy',
                'magento-force' => 'override',
                'magento-root-dir' => './magento',
            ],
        ];

        $composerJson->fwrite(json_encode($json, JSON_PRETTY_PRINT));

        $composer->install($projectDirectory, $composerJson);

        self::assertFileDoesNotExist(
            $projectDirectory->getPathname() . '/magento/app/design/frontend/test/default/installSort/test1.phtml',
        );

        $composerJson = new SplTempFileObject();

        $json = [
            'repositories' => [
                [
                    'type' => 'artifact',
                    'url' => $artifactDirectory->getRealPath(),
                ],
            ],
            'require' => [
                'magento-hackathon/magento-composer-installer-test-sort1' => '1.0.0',
                'magento-hackathon/magento-composer-installer' => '*',
            ],
            'config' => [
                'allow-plugins' => [
                    'magento-hackathon/magento-composer-installer' => true,
                ],
            ],
            'extra' => [
                'magento-deploysttrategy' => 'copy',
                'magento-force' => 'override',
                'magento-root-dir' => './magento',
            ],
        ];

        $composerJson->fwrite(json_encode($json, JSON_PRETTY_PRINT));

        $composer->update($projectDirectory, $composerJson);


        self::assertFileExists(
            $projectDirectory->getPathname() . '/magento/app/design/frontend/test/default/installSort/test1.phtml',
        );
    }
}

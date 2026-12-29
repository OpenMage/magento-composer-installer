<?php

declare(strict_types=1);

/**
 *
 *
 *
 *
 */

namespace MagentoHackathon\Composer\Magento\Regression;

use Cotya\ComposerTestFramework;
use MagentoHackathon\Composer\Magento\FullStack\FullStackTestCase;
use PHPUnit\Framework\Attributes\Group;
use SplFileInfo;
use SplTempFileObject;

final class UpdatePluginTest extends FullStackTestCase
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
                'magento-hackathon/magento-composer-installer' => '999.0.0',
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


        $composerJson = new SplTempFileObject();

        $json = [
            'repositories' => [
                [
                    'type' => 'artifact',
                    'url' => $artifactDirectory->getRealPath(),
                ],
            ],
            'require' => [
                'magento-hackathon/magento-composer-installer' => '997.0.0',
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

        try {
            $composer->update($projectDirectory, $composerJson);
            self::fail('This point should not be reached but an exception should have been thrown');
        } catch (\Exception $e) {
            self::assertStringContainsString('Dont update the', $e->getMessage());
        }
    }
}

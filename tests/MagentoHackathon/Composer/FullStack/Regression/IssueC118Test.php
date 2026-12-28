<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\Regression;

use Cotya\ComposerTestFramework;
use MagentoHackathon\Composer\Magento\FullStack\FullStackTestCase;
use PHPUnit\Framework\Attributes\Group;
use SplFileInfo;
use SplTempFileObject;
use Symfony\Component\Process\Process;

final class IssueC118Test extends FullStackTestCase
{
    #[Group('regression')]
    public function testInstallAndUpdateForDeprecatedMessagePackages(): void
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
                [
                    'type' => 'composer',
                    'url' => 'https://packages.firegento.com',
                ],
            ],
            'require' => [
                'firegento/pdf' => '1.2.0',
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

        $composer->install($projectDirectory, $composerJson);
        $this->assertNoDeprecatedNotice($composer->getLastRunProcessObject());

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
                'firegento/pdf' => '1.2.0',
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
        $this->assertNoDeprecatedNotice($composer->getLastRunProcessObject());
    }

    private function assertNoDeprecatedNotice(Process $process): void
    {
        self::assertStringNotContainsString(
            'Deprecation Notice',
            $process->getErrorOutput(),
            'The last command contained a Deprecated Notice',
        );
    }
}

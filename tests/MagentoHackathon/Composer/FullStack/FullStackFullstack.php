<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento;

use Composer\Util\Filesystem;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\Process;

final class FullStackFullstack extends FullStack\AbstractFullstack
{
    public function __construct()
    {
        parent::__construct(self::class);
    }
    protected function prepareCleanDirectories(): void
    {
        $fs = new Filesystem();
        $fs->removeDirectory(self::getBasePath() . '/htdocs');
        $fs->ensureDirectoryExists(self::getBasePath() . '/htdocs');

        $fs->removeDirectory(self::getBasePath() . '/magento/vendor');
        $fs->remove(self::getBasePath() . '/magento/composer.lock');
        $fs->removeDirectory(self::getBasePath() . '/magento-modules/vendor');
        $fs->remove(self::getBasePath() . '/magento-modules/composer.lock');
    }

    protected function installBaseMagento(): void
    {
        $process = new Process(
            [self::getComposerCommand() . ' install ' . self::getComposerArgs() . ' --working-dir="./"'],
            self::getBasePath() . '/magento',
        );
        $process->setTimeout(60 * 10);
        $process->run();
        self::logProcessOutput($process, 'installBaseMagento');
        $this->assertProcess($process);
    }

    protected function getMethodRunConfigs(): array
    {
        return [
            'symlink' => [
                1 => [
                    'module_composer_json' => 'composer_1.json',
                ],
                2 => [
                    'module_composer_json' => 'composer_2.json',
                ],
                3 => [
                    'module_composer_json' => 'composer_1.json',
                ],
            ],
            'copy' => [
                1 => [
                    'module_composer_json' => 'composer_1_copy.json',
                ],
                2 => [
                    'module_composer_json' => 'composer_2_copy.json',
                ],
                3 => [
                    'module_composer_json' => 'composer_1_copy.json',
                ],
            ],
            'copy_force' => [
                1 => [
                    'module_composer_json' => 'composer_1_copy_force.json',
                ],
                2 => [
                    'module_composer_json' => 'composer_2_copy_force.json',
                ],
                3 => [
                    'module_composer_json' => 'composer_1_copy_force.json',
                ],
            ],

        ];
    }

    public static function methodProvider(): array
    {
        return [
            ['symlink'],
            ['copy'],
            ['copy_force'],
        ];
    }

    #[DataProvider('methodProvider')]
    public function testEverything(string $method): void
    {
        self::markTestIncomplete();
        self::assertFileExists(
            self::getBasePath() . '/artifact/openmage-magento-composer-installer-999.0.0.zip',
        );

        $methods = $this->getMethodRunConfigs();

        $runs = $methods[$method];

        $this->prepareCleanDirectories();

        $this->installBaseMagento();

        foreach ($runs as $run => $value) {
            $this->changeModuleComposerFileAndUpdate(
                $value['module_composer_json'],
                ($run === 1) ? 'install' : 'update',
            );

            switch ($run) {
                case 1:
                case 3:
                    foreach ($this->getFirstOnlyFileTestSet() + $this->getFirstExistTestSet() as $file) {
                        self::assertFileExists(self::getBasePath() . '/htdocs/' . $file);
                    }
                    foreach ($this->getFirstNotExistTestSet() as $file) {
                        self::assertFileDoesNotExist(self::getBasePath() . '/htdocs/' . $file);
                    }
                    if ($method === 'copy_force') {
                        self::assertStringEqualsFile(
                            self::getBasePath() . '/htdocs/app/design/frontend/test/default/installSort/test1.phtml',
                            'testcontent2',
                        );
                        self::assertStringEqualsFile(
                            self::getBasePath() . '/htdocs/app/design/frontend/test/default/installSort/test2.phtml',
                            'testcontent3',
                        );
                    }
                    break;
                case 2:
                    if ($method === 'symlink') {
                        foreach ($this->getFirstOnlyFileTestSet() as $file) {
                            self::assertFileDoesNotExist(self::getBasePath() . '/htdocs/' . $file);
                        }
                    }
                    foreach ($this->getSecondExistTestSet() as $file) {
                        self::assertFileExists(self::getBasePath() . '/htdocs/' . $file);
                    }
                    break;
            }
        }
    }

    protected function changeModuleComposerFileAndUpdate($file, $command = 'update'): void
    {
        $magentoModuleComposerFile = self::getBasePath() . '/magento-modules/composer.json';
        if (file_exists($magentoModuleComposerFile)) {
            unlink($magentoModuleComposerFile);
        }
        copy(
            self::getBasePath() . '/magento-modules/' . $file,
            $magentoModuleComposerFile,
        );

        $process = new Process(
            [sprintf(
                '%s %s %s  --optimize-autoloader --working-dir="./"',
                self::getComposerCommand(),
                $command,
                self::getComposerArgs(),
            )],
            self::getBasePath() . '/magento-modules',
        );
        $process->setTimeout(300);
        $process->run();
        self::logProcessOutput($process);
        $this->assertProcess($process);
    }

    protected function getFirstOnlyFileTestSet(): array
    {
        return [
            'app/etc/modules/Aoe_Profiler.xml',
            'app/design/frontend/test/default/issue76/Foobar/issue76.phtml',
            'app/design/frontend/wildcard/wildcard.phtml',
            //            'composer_lib/autoload.php',
            //            'composer_lib/magento-hackathon/magento-composer-installer-test-library/composer.json',
            'app/design/frontend/test/default/updateFileRemove/design/test2.phtml',
        ];
    }

    protected function getFirstNotExistTestSet(): array
    {
        return [
            'app/design/frontend/test/default/issue76/Foobar/Foobar/issue76.phtml',
            'app/design/frontend/frontend/wildcard/wildcard.phtml',
            'app/app/code/test.php',
            'index.php',
            'shell/compiler.php',
            'app/design/frontend/test/default/updateFileRemove/test2.phtml',
        ];
    }

    protected function getFirstExistTestSet(): array
    {
        return [
            'app/design/frontend/test/default/updateFileRemove/design/test1.phtml',
            'app/design/frontend/test/default/updateFileRemove/design/test2.phtml',
            'shell/log.php',
        ];
    }

    protected function getSecondExistTestSet(): array
    {
        return [
            'app/design/frontend/test/default/updateFileRemove/design/test1.phtml',
        ];
    }
}

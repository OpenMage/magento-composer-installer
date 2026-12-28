<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\FullStack;

use Composer\Util\Filesystem;
use Symfony\Component\Process\Process;

final class GlobalPluginFullstack extends AbstractFullstack
{
    public function __construct()
    {
        parent::__construct(self::class);
    }
    protected static $processLogCounter = 1;

    protected function setUp(): void {}

    protected function tearDown(): void {}

    protected function prepareCleanDirectories(): void
    {
        $fs = new Filesystem();
        $fs->removeDirectory(self::getBasePath() . '/home/vendor');
        $fs->removeDirectory(self::getBasePath() . '/home/cache');
        $fs->remove(self::getBasePath() . '/home/composer.lock');
    }

    public function testGlobalInstall(): void
    {
        self::markTestSkipped('This has not been implemented yet.');
        $process = new Process(
            self::getComposerCommand() . ' global install ' . self::getComposerArgs(),
            self::getProjectRoot(),
        );
        $process->setEnv(['COMPOSER_HOME' => self::getBasePath() . '/home']);

        $process->run();
        $this->assertProcess($process);
    }

    public function testGlobalUpdate(): void
    {
        self::markTestSkipped('This has not been implemented yet.');
        $process = new Process(
            self::getComposerCommand() . ' global update ' . self::getComposerArgs(),
            self::getProjectRoot(),
        );
        $process->setEnv(['COMPOSER_HOME' => self::getBasePath() . '/home']);

        $process->run();
        $this->assertProcess($process);
    }
}

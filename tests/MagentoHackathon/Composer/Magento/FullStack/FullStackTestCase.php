<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\FullStack;

use PHPUnit\Framework\TestCase;
use SplFileInfo;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Replacement for Cotya\ComposerTestFramework\PHPUnit\FullStackTestCase,
 * which is not compatible with PHPUnit >= 6.
 */
abstract class FullStackTestCase extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        $tempPath = self::getTempComposerProjectPath()->getPathname();

        $fs = new Filesystem();
        $fs->remove($tempPath);
        $fs->mkdir($tempPath);
    }

    protected static function getTempComposerProjectPath(): SplFileInfo
    {
        $baseDir = DIRECTORY_SEPARATOR === '\\' ? 'C:' : sys_get_temp_dir();

        return new SplFileInfo(
            sprintf('%s/ComposerTests/%s', $baseDir, str_replace('\\', '_', static::class)),
        );
    }
}

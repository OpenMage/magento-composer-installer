<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\Patcher;

use MagentoHackathon\Composer\Magento\ProjectConfig;
use org\bovigo\vfs\vfsStream;
use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\Group('patcher')]
final class BootstrapTest extends TestCase
{
    /**
     * @param $mageFile
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('mageFileProvider')]
    public function testMageFileIsChangedAfterPatching(string $mageFile): void
    {
        $structure = ['app' => ['Mage.php' => file_get_contents($mageFile)]];
        vfsStream::setup('root', null, $structure);

        $config = new ProjectConfig(
            [
                ProjectConfig::EXTRA_WITH_BOOTSTRAP_PATCH_KEY => true,
                ProjectConfig::MAGENTO_ROOT_DIR_KEY => vfsStream::url('root'),
            ],
            [],
        );

        $mageClassFile = vfsStream::url('root/app/Mage.php');
        $patcher = Bootstrap::fromConfig($config);

        self::assertTrue($patcher->canApplyPatch());
        self::assertFileEquals($mageFile, $mageClassFile);

        $patcher->patch();

        self::assertFalse($patcher->canApplyPatch());
        self::assertFileNotEquals($mageFile, $mageClassFile);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('mageFileProvider')]
    public function testMageFileIsNotModifiedWhenThePatchingFeatureIsOff(string $mageFile): void
    {
        $structure = ['app' => ['Mage.php' => file_get_contents($mageFile)]];
        vfsStream::setup('root', null, $structure);

        $config = new ProjectConfig(
            [
                ProjectConfig::EXTRA_WITH_BOOTSTRAP_PATCH_KEY => false,
                ProjectConfig::MAGENTO_ROOT_DIR_KEY => vfsStream::url('root'),
            ],
            [],
        );

        $mageClassFile = vfsStream::url('root/app/Mage.php');
        $patcher = Bootstrap::fromConfig($config);

        self::assertFalse($patcher->canApplyPatch());
        self::assertFileEquals($mageFile, $mageClassFile);

        $patcher->patch();

        self::assertFileEquals($mageFile, $mageClassFile);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('mageFileProvider')]
    public function testBootstrapPatchIsAppliedByDefault(string $mageFile): void
    {
        $structure = ['app' => ['Mage.php' => file_get_contents($mageFile)]];
        vfsStream::setup('root', null, $structure);

        $config = new ProjectConfig(
            // the patch flag is not declared on purpose
            [ProjectConfig::MAGENTO_ROOT_DIR_KEY => vfsStream::url('root')],
            [],
        );

        $mageClassFile = vfsStream::url('root/app/Mage.php');
        $patcher = Bootstrap::fromConfig($config);

        self::assertTrue($patcher->canApplyPatch());
        self::assertFileEquals($mageFile, $mageClassFile);

        $patcher->patch();

        self::assertFalse($patcher->canApplyPatch());
        self::assertFileNotEquals($mageFile, $mageClassFile);
    }

    public static function mageFileProvider(): array
    {
        $fixturesBasePath = __DIR__ . '/../../../../res/fixtures';
        return [
            [$fixturesBasePath . '/php/Mage/Mage-v1.9.1.0.php'],
        ];
    }

    public function testPatchingDoesNotThrowIfDisabledAndRunWithMissingMagePhpFile(): void
    {
        vfsStream::setup('root', null, []); // empty FS

        $config = new ProjectConfig(
            [
                ProjectConfig::EXTRA_WITH_BOOTSTRAP_PATCH_KEY => false,
                ProjectConfig::MAGENTO_ROOT_DIR_KEY => vfsStream::url('root'),
            ],
            [],
        );

        $patcher = Bootstrap::fromConfig($config);

        self::assertFalse($patcher->canApplyPatch());
        self::assertFalse($patcher->patch());
    }

    public function testPatchingThrowsIfEnabledAndRunWithMissingMagePhpFile(): void
    {
        vfsStream::setup('root', null, []); // empty FS

        $config = new ProjectConfig(
            [
                ProjectConfig::EXTRA_WITH_BOOTSTRAP_PATCH_KEY => true,
                ProjectConfig::MAGENTO_ROOT_DIR_KEY => vfsStream::url('root'),
            ],
            [],
        );

        $this->expectException(\DomainException::class);
        Bootstrap::fromConfig($config)->patch();
    }
}

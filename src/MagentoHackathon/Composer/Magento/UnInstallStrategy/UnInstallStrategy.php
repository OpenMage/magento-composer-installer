<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\UnInstallStrategy;

use Composer\Util\Filesystem;

/**
 * Class UnInstallStrategy
 * @package MagentoHackathon\Composer\Magento\UnInstallStrategy
 * @author  Aydin Hassan <aydin@hotmail.co.uk>
 * @see UnInstallStrategyTest
 */
class UnInstallStrategy implements UnInstallStrategyInterface
{
    /**
     * The root dir for uninstalling from. Should be project root.
     */
    public function __construct(
        protected Filesystem $fileSystem,
        protected string $rootDir,
    ) {}

    /**
     * UnInstall the extension given the list of install files
     */
    public function unInstall(array $files): void
    {
        foreach ($files as $file) {
            $file = $this->rootDir . $file;

            /*
            because of different reasons the file can be already gone.
            example:
            - file got deployed by multiple modules(should only happen with copy force)
            - user did things

            when the file is a symlink, but the target is already gone, file_exists returns false
            */

            if (is_link($file)) {
                if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                    if (!@unlink($file)) {
                        @rmdir($file);
                    }
                } else {
                    $this->fileSystem->unlink($file);
                }
            }

            if (file_exists($file)) {
                $this->fileSystem->remove($file);
            }

            $parentDir = dirname($file);
            while (is_dir($parentDir)
                && $this->fileSystem->isDirEmpty($parentDir)
                && $parentDir !== $this->rootDir
            ) {
                $this->fileSystem->removeDirectory($parentDir);
                $parentDir = dirname($parentDir);
            }
        }
    }
}

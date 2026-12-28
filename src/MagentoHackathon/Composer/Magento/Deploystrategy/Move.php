<?php

/**
 * Composer Magento Installer
 */

namespace MagentoHackathon\Composer\Magento\Deploystrategy;

use Exception;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Move deploy strategy
 * Ref: https://github.com/Cotya/magento-composer-installer/issues/176
 */
class Move extends Copy
{
    /**
     * transfer by moving files
     */
    protected function transfer(string $item, string $subDestPath): bool
    {
        return rename($item, $subDestPath);
    }

    protected function afterDeploy(): void
    {
        if (is_dir($this->sourceDir)) {
            $this->removeDir($this->sourceDir);
        }
    }

    /**
     * Recursively remove files and folders from given path
     *
     * @throws Exception
     */
    private function removeDir(string $path): void
    {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        /** @var SplFileInfo $fileInfo */
        foreach ($iterator as $fileInfo) {
            $filename = $fileInfo->getFilename();
            if ($filename != '..' && $filename !== '.') {
                $removeAction = ($fileInfo->isDir() ? 'rmdir' : 'unlink');
                try {
                    $removeAction($fileInfo->getRealPath());
                } catch (Exception $e) {
                    if (strpos($e->getMessage(), 'Directory not empty')) {
                        $this->removeDir($fileInfo->getRealPath());
                    } else {
                        throw new Exception(sprintf('%s could not be removed.', $fileInfo->getRealPath()), $e->getCode(), $e);
                    }
                }
            }
        }
        rmdir($path);
    }
}

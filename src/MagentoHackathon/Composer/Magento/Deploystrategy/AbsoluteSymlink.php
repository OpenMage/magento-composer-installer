<?php

namespace MagentoHackathon\Composer\Magento\Deploystrategy;

/**
 * Absolute Symlink deploy strategy
 */
class AbsoluteSymlink extends Symlink
{
    protected function symlink(string $relSourcePath, string $destPath, string $absSourcePath): bool
    {
        // make symlinks always absolute on Windows because of #142
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $absSourcePath = str_replace('/', '\\', $absSourcePath);
        }
        return symlink($absSourcePath, $destPath);
    }
}

<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\Repository;

use MagentoHackathon\Composer\Magento\InstalledPackage;

/**
 * Interface InstalledPackageRepositoryInterface
 * @package MagentoHackathon\Composer\Magento\Repository
 * @author  Aydin Hassan <aydin@hotmail.co.uk>
 */
interface InstalledPackageRepositoryInterface
{
    /**
     * Get all installed packages
     *
     * @return InstalledPackage[]
     */
    public function findAll(): array;

    public function findByPackageName(string $packageName): ?InstalledPackage;

    public function remove(InstalledPackage $package): void;

    public function add(InstalledPackage $package): void;

    public function has(string $packageName, ?string $version = null): bool;
}

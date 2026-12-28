<?php

namespace MagentoHackathon\Composer\Magento;

/**
 * Class InstalledPackageDumper
 * @package MagentoHackathon\Composer\Magento
 */
class InstalledPackageDumper
{
    public function dump(InstalledPackage $installedPackage): array
    {
        return [
            'packageName'       => $installedPackage->getName(),
            'version'           => $installedPackage->getVersion(),
            'installedFiles'    => $installedPackage->getInstalledFiles(),
        ];
    }

    public function restore(array $data): InstalledPackage
    {
        return new InstalledPackage($data['packageName'], $data['version'], $data['installedFiles']);
    }
}

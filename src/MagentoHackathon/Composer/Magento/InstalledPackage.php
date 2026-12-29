<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento;

/**
 * Class InstalledPackage
 * @package MagentoHackathon\Composer\Magento
 * @author Aydin Hassan <aydin@wearejh.com>
 */
class InstalledPackage
{
    public function __construct(
        protected string $name,
        protected string $version,
        protected array $installedFiles,
    ) {}

    public function getName(): string
    {
        return $this->name;
    }

    public function getVersion(): string
    {
        return $this->version;
    }

    public function getUniqueName(): string
    {
        return sprintf('%s-%s', $this->getName(), $this->getVersion());
    }

    public function getInstalledFiles(): array
    {
        return $this->installedFiles;
    }
}

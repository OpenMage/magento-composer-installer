<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\Deploy\Manager;

use MagentoHackathon\Composer\Magento\Deploystrategy\DeploystrategyAbstract;

class Entry
{
    protected ?string $packageName = null;

    protected DeploystrategyAbstract $deployStrategy;

    public function setPackageName(string $packageName): void
    {
        $this->packageName = $packageName;
    }

    public function getPackageName(): ?string
    {
        return $this->packageName;
    }

    public function setDeployStrategy(DeploystrategyAbstract $deployStrategy): void
    {
        $this->deployStrategy = $deployStrategy;
    }

    public function getDeployStrategy(): DeploystrategyAbstract
    {
        return $this->deployStrategy;
    }
}

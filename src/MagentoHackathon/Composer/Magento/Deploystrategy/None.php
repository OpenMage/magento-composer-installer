<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\Deploystrategy;

/**
 * None deploy strategy
 * @see NoneTest
 */
class None extends DeploystrategyAbstract
{
    /**
     * Deploy nothing
     */
    protected function createDelegate(string $source, string $dest): bool
    {
        return true;
    }

    /**
     * Deploy nothing
     */
    public function create(string $source, string $dest): bool
    {
        return true;
    }
}

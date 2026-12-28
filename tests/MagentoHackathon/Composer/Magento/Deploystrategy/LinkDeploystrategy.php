<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\Deploystrategy;

final class LinkDeploystrategy extends AbstractDeploystrategy
{
    public function __construct()
    {
        parent::__construct(self::class);
    }
    /**
     * @param $src
     * @param $dest
     * @return Link
     */
    public function getTestDeployStrategy($src, $dest): \MagentoHackathon\Composer\Magento\Deploystrategy\Link
    {
        return new Link($src, $dest);
    }

    /**
     * @param bool $isDir
     */
    public function getTestDeployStrategyFiletype($isDir = false): string
    {
        if ($isDir) {
            return self::TEST_FILETYPE_DIR;
        }

        return self::TEST_FILETYPE_FILE;
    }
}

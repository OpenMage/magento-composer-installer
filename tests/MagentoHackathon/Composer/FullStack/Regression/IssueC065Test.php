<?php

declare(strict_types=1);

/**
 * Copyright (c) 2008-2015 dotSource GmbH.
 * All rights reserved.
 * http://www.dotsource.de
 *
 * Created:
 * 26.08.2015
 *
 * Contributors:
 * Felix Glaser - initial contents
 *
 * @category    Dotsource
 */

namespace MagentoHackathon\Composer\FullStack\Regression;

use Composer\Util\Filesystem;
use Cotya\ComposerTestFramework;
use Cotya\ComposerTestFramework\Composer\Wrapper;
use MagentoHackathon\Composer\Magento\FullStack\FullStackTestCase;
use PHPUnit\Framework\Attributes\Group;
use SplFileInfo;
use SplFileObject;
use SplTempFileObject;

final class IssueC065Test extends FullStackTestCase
{
    private Wrapper $composer;

    private SplFileInfo $projectDirectory;

    private SplFileInfo $artifactDirectory;

    private string $testFilePath;

    protected function setUp(): void
    {
        $this->composer = new Wrapper();
        $this->projectDirectory = new SplFileInfo(self::getTempComposerProjectPath()->__toString());
        $this->artifactDirectory = new SplFileInfo(__DIR__ . '/../../../../../tests/FullStackTest/artifact');
        $this->testFilePath = $this->projectDirectory->getPathname() . '/mage/app/code/local/Test/Module';
    }

    private function prepareProject(): void
    {
        $fs = new Filesystem();
        $fs->remove($this->projectDirectory->getPathname() . '/mage/app');
        $fs->ensureDirectoryExists($this->projectDirectory->getPathname() . '/app/code/local/Test/Module');

        $modman = new SplFileObject($this->projectDirectory->getPathname() . '/modman', 'w');
        $modmanContent = <<<MODMAN
app/code/local/*    app/code/local/
MODMAN;

        $modman->fwrite($modmanContent);
    }

    #[Group('regression')]
    public function testIncludeRootPackageNotSet(): void
    {
        self::markTestIncomplete();
        $this->prepareProject();

        $composerJson = new SplTempFileObject();
        $composerJsonContent = <<<JSON
{
    "name": "test/module",
    "type": "magento-module",
    "repositories": [
        {
            "type": "artifact",
            "url": "$this->artifactDirectory/"
        },
        {
            "type": "composer",
            "url": "https://packages.firegento.com"
        }
    ],
    "require": {
        "magento-hackathon/magento-composer-installer": "999.0.0"
    },
    "config": {
        "allow-plugins": {
            "magento-hackathon/magento-composer-installer": true
        }
    },
    "extra": {
        "magento-deploy-strategy": "symlink",
        "magento-root-dir": "./mage"
    }

}
JSON;

        $composerJson->fwrite($composerJsonContent);

        $this->composer->install($this->projectDirectory, $composerJson);

        self::assertFileDoesNotExist($this->testFilePath);
    }

    #[Group('regression')]
    public function testIncludeRootPackageIsFalse(): void
    {
        self::markTestIncomplete();
        $this->prepareProject();


        $composerJson = new SplTempFileObject();
        $composerJsonContent = <<<JSON
{
    "name": "test/module",
    "type": "magento-module",
    "repositories": [
        {
            "type": "artifact",
            "url": "$this->artifactDirectory/"
        },
        {
            "type": "composer",
            "url": "https://packages.firegento.com"
        }
    ],
    "require": {
        "magento-hackathon/magento-composer-installer": "999.0.0"
    },
    "config": {
        "allow-plugins": {
            "magento-hackathon/magento-composer-installer": true
        }
    },
    "extra": {
        "magento-deploy-strategy": "symlink",
        "magento-root-dir": "./mage",
        "include-root-package": false
    }

}
JSON;

        $composerJson->fwrite($composerJsonContent);

        $this->composer->install($this->projectDirectory, $composerJson);

        self::assertFileDoesNotExist($this->testFilePath);
    }

    #[Group('regression')]
    public function testIncludeRootPackageIsTrue(): void
    {
        self::markTestIncomplete();
        $this->prepareProject();

        $composerJson = new SplTempFileObject();
        $composerJsonContent = <<<JSON
{
    "name": "test/module",
    "type": "magento-module",
    "repositories": [
        {
            "type": "artifact",
            "url": "$this->artifactDirectory/"
        },
        {
            "type": "composer",
            "url": "https://packages.firegento.com"
        }
    ],
    "require": {
        "magento-hackathon/magento-composer-installer": "999.0.0"
    },
    "config": {
        "allow-plugins": {
            "magento-hackathon/magento-composer-installer": true
        }
    },
    "extra": {
        "magento-deploy-strategy": "symlink",
        "magento-root-dir": "./mage",
        "include-root-package": true
    }

}
JSON;

        $composerJson->fwrite($composerJsonContent);

        $this->composer->install($this->projectDirectory, $composerJson);

        self::assertFileExists($this->testFilePath);
    }
}

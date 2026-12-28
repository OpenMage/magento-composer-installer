<?php

declare(strict_types=1);

use Rector\Caching\ValueObject\Storage\FileCacheStorage;
use Rector\Config\RectorConfig;
use Rector\Exception\Configuration\InvalidConfigurationException;
use Rector\PHPUnit\CodeQuality\Rector\Class_\PreferPHPUnitThisCallRector;
use Rector\PHPUnit\Set\PHPUnitSetList;

try {
    return RectorConfig::configure()
        ->withFileExtensions(['php'])
        ->withCache(
            cacheDirectory: '.cache/.rector.cache',
            cacheClass: FileCacheStorage::class,
        )
        ->withSets([
            PHPUnitSetList::COMPOSER_BASED,
        ])
        ->withPhpSets(
            php82: true,
        )
        ->withPaths([
            __DIR__,
        ])
        ->withSkipPath(__DIR__ . '/vendor')
        ->withSkip([
            # skip: use static methods
            PreferPHPUnitThisCallRector::class,
        ])
        ->withPreparedSets(
            deadCode: true,
            codeQuality: true,
            codingStyle: true,
            typeDeclarations: true,
            privatization: true,
            naming: false,
            carbon: true,
            rectorPreset: true,
            phpunitCodeQuality: true,
            doctrineCodeQuality: false,
            symfonyCodeQuality: true,
            symfonyConfigs: true,
        );
} catch (InvalidConfigurationException $exception) {
    echo $exception->getMessage();
    exit(1);
}

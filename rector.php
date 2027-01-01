<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withCache(
        __DIR__ . '/var/cache/rector',
    )
    ->withPaths([
        __DIR__ . '/bin',
        __DIR__ . '/lib',
        __DIR__ . '/src',
    ])
    ->withSkip([
    ])
    ->withRules([
        \Eventum\Rector\ReplaceSuppressedCountWithEmptyAndCountRector::class,
    ])
    ->withPhpSets(
        php74: true,
    );

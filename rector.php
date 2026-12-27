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
        \Rector\Php53\Rector\Ternary\TernaryToElvisRector::class,
        \Rector\Php55\Rector\Class_\ClassConstantToSelfClassRector::class,
        \Rector\Php70\Rector\If_\IfToSpaceshipRector::class,
        \Rector\Php70\Rector\StmtsAwareInterface\IfIssetToCoalescingRector::class,
        \Rector\Php70\Rector\Ternary\TernaryToSpaceshipRector::class,
        \Rector\Php70\Rector\Variable\WrapVariableVariableNameInCurlyBracesRector::class,
        \Rector\Php71\Rector\FuncCall\RemoveExtraParametersRector::class,
        \Rector\Php71\Rector\TryCatch\MultiExceptionCatchRector::class,
        \Rector\Php73\Rector\FuncCall\ArrayKeyFirstLastRector::class,
        \Rector\Php73\Rector\FuncCall\SetCookieRector::class,
        \Rector\Php73\Rector\FuncCall\StringifyStrNeedlesRector::class,
    ])
    ->withRules([
        \Eventum\Rector\ReplaceSuppressedCountWithEmptyAndCountRector::class,
    ])
    ->withPhpSets();

<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withPaths([__DIR__.'/src', __DIR__.'/tests'])
    ->withPhpSets()
    ->withComposerBased(doctrine: true, symfony: true, twig: true, phpunit: true)
    ->withPreparedSets(deadCode: true, codeQuality: true, codingStyle: false, typeDeclarations: true, earlyReturn: true)
    ->withSkip([
        Rector\CodeQuality\Rector\ClassMethod\LocallyCalledStaticMethodToNonStaticRector::class,
        Rector\CodeQuality\Rector\If_\ExplicitNullableObjectInstanceRector::class,
        Rector\Instanceof_\Rector\Ternary\FlipNegatedTernaryInstanceofRector::class,
    ])
    ->withImportNames(importShortClasses: false);

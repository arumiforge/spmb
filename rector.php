<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use RectorLaravel\Set\LaravelSetList;

/*
 * Rector (docs/rewrite-plan.md §9.1): dry run in `composer lint` and CI, writes with `composer fix`.
 * PHP sets follow composer.json (`php: ^8.6`); Laravel sets follow the installed laravel/framework version
 * (the Laravel rules ship inside rector/rector, D-267).
 */
return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/app',
        __DIR__.'/bootstrap',
        __DIR__.'/config',
        __DIR__.'/database',
        __DIR__.'/routes',
        __DIR__.'/scripts',
        __DIR__.'/tests',
    ])
    ->withSkip([
        __DIR__.'/bootstrap/cache',
        // The code base starts every query with `Model::query()`; the static form is only another style.
        RectorLaravel\Rector\MethodCall\EloquentQueryToModelStaticMethodRector::class,
        // Test bootstrap and plain scripts run before the application (facades) exists.
        RectorLaravel\Rector\ArrayDimFetch\ServerVariableToRequestFacadeRector::class => [__DIR__.'/tests/Support', __DIR__.'/scripts'],
        RectorLaravel\Rector\ArrayDimFetch\EnvVariableToEnvHelperRector::class => [__DIR__.'/tests/Support', __DIR__.'/scripts'],
        RectorLaravel\Rector\Coalesce\ApplyDefaultInsteadOfNullCoalesceRector::class => [__DIR__.'/tests/Support', __DIR__.'/scripts'],
        RectorLaravel\Rector\FuncCall\UnlinkFuncCallToFileFacadeDeleteRector::class => [__DIR__.'/tests/Support', __DIR__.'/scripts'],
    ])
    ->withCache(__DIR__.'/build/rector')
    ->withPhpSets()
    ->withComposerBased(laravel: true)
    ->withSets([
        LaravelSetList::LARAVEL_CODE_QUALITY,
        LaravelSetList::LARAVEL_COLLECTION,
        LaravelSetList::LARAVEL_TYPE_DECLARATIONS,
        LaravelSetList::LARAVEL_TESTING,
        LaravelSetList::LARAVEL_FACADE_ALIASES_TO_FULL_NAMES,
    ])
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        typeDeclarations: true,
        earlyReturn: true,
    )
    ->withImportNames(importShortClasses: false, removeUnusedImports: false);

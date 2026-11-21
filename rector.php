<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\MethodCall\RemoveNullNamedArgOnNullDefaultParamRector;
use Rector\Symfony\Symfony73\Rector\Class_\GetFiltersAndFunctionsToAsTwigAttributeRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/src',
        __DIR__ . '/tests',
    ])
    ->withCache(__DIR__ . '/var/cache/rector')
    ->withSymfonyContainerXml(__DIR__ . '/var/cache/dev/App_KernelDevDebugContainer.xml')
    // Target PHP 8.5: modern syntax and deprecations
    ->withPhpSets(php85: true)
    // Symfony, Doctrine, PHPUnit and Twig sets matching the installed versions (composer.lock)
    ->withComposerBased(twig: true, doctrine: true, phpunit: true, symfony: true)
    // Annotations and docblocks replaced by PHP attributes
    ->withAttributesSets()
    // No codeQuality: it replaces `=== null` with `instanceof` (against the project style)
    ->withPreparedSets(deadCode: true, typeDeclarations: true)
    // Imports handled by Rector for namespaced classes, by PHP-CS-Fixer for global classes
    ->withImportNames(importShortClasses: false, removeUnusedImports: true)
    ->withSkip([
        // Rewrites Twig extensions into #[AsTwigFunction] attributes: AbstractExtension is not deprecated
        GetFiltersAndFunctionsToAsTwigAttributeRector::class,
        // Tests sometimes pass `null` explicitly to keep the tested case readable
        RemoveNullNamedArgOnNullDefaultParamRector::class,
    ])
;

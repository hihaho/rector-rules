<?php declare(strict_types=1);

use Pest\Rector\Set\PestSetList;
use Rector\DeadCode\Rector\Class_\RemoveRefactorDuplicatedNodeInstanceCheckRector;
use Rector\Php84\Rector\Foreach_\ForeachToArrayAllRector;
use Rector\Php84\Rector\Foreach_\ForeachToArrayAnyRector;
use Rector\Php84\Rector\Foreach_\ForeachToArrayFindRector;
use Rector\TypeDeclarationDocblocks\Rector\Class_\AddParamTypeToRefactorMethodRector;
use SanderMuller\RectorPreset\Preset;

// sandermuller/rector-preset configures paths, cache, sets and skips. Add only your
// own rules and skips. withPaths() and withCache() replace the preset's values;
// turn a prepared set off with a preset parameter. See
// vendor/sandermuller/rector-preset/README.md.
return Preset::package(
    // Testbench installs Carbon, but this package does not require it, so src/ cannot use it.
    carbon: false,
    // The tests are PHPUnit classes that Pest only runs, so they keep their assertions.
    withoutSets: [PestSetList::CODING_STYLE],
)
    ->withSkip([
        AddParamTypeToRefactorMethodRector::class,
        RemoveRefactorDuplicatedNodeInstanceCheckRector::class,
        // The rules run on every AST node, and a closure call per element costs about twice
        // as much as the loop it replaces.
        ForeachToArrayAllRector::class,
        ForeachToArrayAnyRector::class,
        ForeachToArrayFindRector::class,
        // The calls here are the input of the PHPStan tests.
        __DIR__ . '/tests/PHPStan/data',
    ])
    ->withEditorUrl('phpstorm://open?file=%file%&line=%line%')
    ->withPhpSets(php84: true);

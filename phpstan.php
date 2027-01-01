<?php declare(strict_types=1);

use SanderMuller\PhpstanPreset\Preset;

// sandermuller/phpstan-preset configures the level, paths, extensions, rules and
// shared ignores. Add only your own settings, before build(). See
// vendor/sandermuller/phpstan-preset/README.md.
return Preset::package()
    // Option::PATHS is how a rule learns which paths the consumer configured — the
    // suffix rules need it to build their rename map before traversal starts.
    // Option::REGISTERED_RECTOR_RULES is likewise the only place a registration test
    // can read back what a config file registered. Rector exposes no public accessor
    // for either.
    ->withIgnoredError(identifier: 'classConstant.internal', paths: [
        'src/Rector/NamingClasses/Support/ScanCacheKeys.php',
        'src/Rector/NamingClasses/Support/SuffixRenameMap.php',
        'tests/Config/RenamePropagationRegistrationTest.php',
        'tests/Rector/NamingClasses/RenamePropagation/AbstractRenamePropagationTestCase.php',
        'tests/Rector/NamingClasses/Support/SuffixRenameMapTest.php',
    ])
    // Rector starts its parallel workers with the main process's environment, which is
    // the only channel that reaches this run's workers and nothing else; putenv() is how
    // the main process writes to it. The variable carries this package's prefix, so it
    // overwrites nothing of anyone else's.
    ->withIgnoredError(identifier: 'disallowed.function', message: '#putenv\(\)#', paths: [
        'src/Rector/NamingClasses/Support/MainProcessDigests.php',
        'tests/Rector/NamingClasses/Support/MainProcessDigestsTest.php',
        'tests/Rector/NamingClasses/Support/SuffixRenameMapTest.php',
    ])
    // Without a Laravel extension, PHPStan sees a call that a relation forwards as static.
    ->withIgnoredError(identifier: 'staticMethod.dynamicCall', paths: ['tests/PHPStan/data/pluck.php'])
    ->build();

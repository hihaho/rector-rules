<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Rector\NamingClasses\Support;

use Rector\Configuration\Option;
use Rector\Configuration\Parameter\SimpleParameterProvider;
use Throwable;

/**
 * What the suffix scan's caches are keyed on.
 *
 * Two keys, deliberately different. The decisions key includes a digest of the whole
 * corpus, because a decision depends on every file. The declarations key does not — a
 * file's syntax depends only on that file, and keying it per corpus state is exactly what
 * made an edit re-read everything.
 *
 * Both carry what changes the answer without touching a corpus file: the installed
 * packages (the candidate test reflects over a parent class) and this package's own rule
 * sources.
 *
 * @internal not public API; may change in any release
 *
 * @see \Hihaho\RectorRules\Tests\Rector\NamingClasses\Support\ScanCacheKeysTest
 */
final readonly class ScanCacheKeys
{
    /**
     * @param  string|null  $packageFingerprint  identifies the code that produced a scan;
     *                                           null disables caching for this run
     */
    public function __construct(
        private CorpusFiles $corpusFiles,
        private ?string $packageFingerprint,
    ) {}

    /**
     * @param  list<string>  $paths
     */
    public function cacheKeyFor(string $key, array $paths): ?string
    {
        if ($this->packageFingerprint === null) {
            return null;
        }

        try {
            return json_encode([
                'package' => $this->packageFingerprint,
                'rule' => $key,
                'paths' => $paths,
                'skip' => SimpleParameterProvider::provideArrayParameter(Option::SKIP),
                'suffixes' => $this->corpusFiles->destinationSuffixes(),
                'corpus' => $this->corpusFiles->fingerprintOf($paths),
            ], JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  list<string>  $paths
     */
    public function declarationCacheKeyFor(array $paths): ?string
    {
        if ($this->packageFingerprint === null) {
            return null;
        }

        try {
            return json_encode([
                'package' => $this->packageFingerprint,
                'paths' => $paths,
                'skip' => SimpleParameterProvider::provideArrayParameter(Option::SKIP),
                'suffixes' => $this->corpusFiles->destinationSuffixes(),
            ], JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Whether this process should ignore the stored decisions.
     *
     * Rector passes `--clear-cache` on to every parallel worker. The main process builds its
     * container, and so walks the corpus and stores fresh decisions, before it starts the
     * first worker. Any entry a worker finds was therefore stored during this run, and a
     * worker that honoured the flag would only repeat the walk. So only the main process
     * honours it.
     *
     * Rector itself deletes its cache directory under `--clear-cache` after the container is
     * built, so a worker that starts at once still finds no entry and walks the corpus. The
     * saving is for a worker that starts after another one has stored its result.
     *
     * Rector starts a worker as `<script> worker ...`, so its first argument is `worker`.
     * Rector checks the same argument before it touches its cache (`RectorContainerFactory`),
     * through its own `ArgvInput`, which this package does not depend on.
     */
    public function cacheWasCleared(): bool
    {
        $argv = $_SERVER['argv'] ?? [];

        if (! is_array($argv) || ! in_array('--clear-cache', $argv, true)) {
            return false;
        }

        return ($argv[1] ?? null) !== 'worker';
    }
}

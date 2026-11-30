<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Rector\NamingClasses\Support;

use Rector\Configuration\Option;
use Rector\Configuration\Parameter\SimpleParameterProvider;
use Throwable;

/**
 * What the suffix scan's caches are keyed on.
 *
 * Two keys, deliberately different. The decisions key includes a digest of what the whole
 * corpus declares, because a decision depends on every file's declarations, and on nothing
 * else in them. The declarations key does not — a file's syntax depends only on that file,
 * and keying it per corpus state is exactly what made an edit re-read everything.
 *
 * Neither key holds anything a particular checkout has and another does not: paths are
 * relative to the project root, and nothing depends on when a file was written, so a cache
 * restored on another machine still matches.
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
        private ProjectPath $projectPath = new ProjectPath(),
    ) {}

    /**
     * @param  list<string>  $paths
     * @param  string  $declarationsDigest  `DeclarationIndex::declarationsDigestOf()` for the corpus
     */
    public function cacheKeyFor(string $key, array $paths, string $declarationsDigest): ?string
    {
        if ($this->packageFingerprint === null) {
            return null;
        }

        try {
            return json_encode([
                'package' => $this->packageFingerprint,
                'rule' => $key,
                'paths' => $this->projectPath->relativeIn($paths),
                'skip' => $this->projectPath->relativeIn(SimpleParameterProvider::provideArrayParameter(Option::SKIP)),
                'suffixes' => $this->corpusFiles->destinationSuffixes(),
                'declarations' => $declarationsDigest,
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
                'paths' => $this->projectPath->relativeIn($paths),
                'skip' => $this->projectPath->relativeIn(SimpleParameterProvider::provideArrayParameter(Option::SKIP)),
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

        return ! $this->isParallelWorker();
    }

    /**
     * Whether this process is one of Rector's parallel workers rather than the main process.
     */
    public function isParallelWorker(): bool
    {
        $argv = $_SERVER['argv'] ?? [];

        return is_array($argv) && ($argv[1] ?? null) === 'worker';
    }
}

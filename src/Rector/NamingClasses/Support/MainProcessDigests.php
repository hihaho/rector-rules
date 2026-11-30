<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Rector\NamingClasses\Support;

use JsonException;

/**
 * Hands the declarations digest the main process worked out to its parallel workers, so a
 * worker does not walk the whole corpus again to reach the same digest.
 *
 * It travels in an environment variable: Rector starts every worker with the main process's
 * environment, so it reaches this run's workers and nothing else. A file under the cache
 * directory would not do: a concurrent run in another checkout of the same project shares
 * its keys while its corpus may differ, and Rector deletes the directory under
 * `--clear-cache`.
 *
 * A worker that finds nothing here (an older main process, or caching disabled) works the
 * digest out itself.
 *
 * @internal not public API; may change in any release
 *
 * @see \Hihaho\RectorRules\Tests\Rector\NamingClasses\Support\MainProcessDigestsTest
 */
final readonly class MainProcessDigests
{
    public const string ENVIRONMENT_VARIABLE = 'HIHAHO_RECTOR_RULES_SUFFIX_SCAN_DIGESTS';

    public function __construct(private bool $isParallelWorker) {}

    /**
     * The digest the main process published for this declarations key, in a parallel worker.
     * Always null in the main process, which has to work its own digest out.
     */
    public function find(?string $declarationCacheKey): ?string
    {
        if (! $this->isParallelWorker || $declarationCacheKey === null) {
            return null;
        }

        $digest = $this->published()[$this->entryKeyFor($declarationCacheKey)] ?? null;

        return is_string($digest) && $digest !== '' ? $digest : null;
    }

    /**
     * Makes this digest visible to every worker the main process starts from now on. A worker
     * never publishes: nothing it starts is a worker of this run.
     */
    public function publish(?string $declarationCacheKey, string $digest): void
    {
        if ($this->isParallelWorker || $declarationCacheKey === null) {
            return;
        }

        $published = $this->published();
        $published[$this->entryKeyFor($declarationCacheKey)] = $digest;

        try {
            $encoded = json_encode($published, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return;
        }

        putenv(self::ENVIRONMENT_VARIABLE . '=' . $encoded);
    }

    /**
     * @return array<mixed>
     */
    private function published(): array
    {
        $encoded = getenv(self::ENVIRONMENT_VARIABLE);

        if (! is_string($encoded) || $encoded === '') {
            return [];
        }

        try {
            $decoded = json_decode($encoded, true, 2, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [];
        }

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * The declarations key covers everything the digest depends on outside the corpus: the
     * installed packages, the paths, the skip list and the destination suffixes.
     */
    private function entryKeyFor(string $declarationCacheKey): string
    {
        return hash('xxh128', $declarationCacheKey);
    }
}

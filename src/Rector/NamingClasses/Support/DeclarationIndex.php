<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Rector\NamingClasses\Support;

/**
 * This run's view of what every corpus file declares, backed by the per-file cache.
 *
 * A file whose stat digest still matches its entry is answered without being opened, so an
 * edit costs one re-parse and leaves the rest of the corpus as a `stat`. A file whose stat
 * digest moved but whose bytes did not, the whole corpus after a fresh checkout on a CI
 * runner, costs a read and a hash instead of a parse.
 *
 * Entries are keyed by the file's path relative to the project root (`ProjectPath`), so a
 * cache restored into another checkout still finds them.
 *
 * @internal not public API; may change in any release
 *
 * @see \Hihaho\RectorRules\Tests\Rector\NamingClasses\Support\DeclarationIndexTest
 *
 * @phpstan-type FileDeclarations array{digest: string, contentHash: string, names: list<string>, classes: list<ClassDeclaration>}
 */
final class DeclarationIndex
{
    /** @var array<string, FileDeclarations> keyed by project-relative path */
    private array $entries = [];

    /**
     * Files re-parsed this run whose modification time is still in the current second.
     * They are used in memory but never written, for the reason `CorpusFiles::isFileSettled()`
     * gives.
     *
     * @var array<string, true>
     */
    private array $unsettled = [];

    private ?string $cacheKey = null;

    private bool $isDirty = false;

    /**
     * How many entries the cache held when this run loaded it, so a corpus that only lost
     * files still gets written back instead of keeping them forever.
     */
    private int $loadedCount = 0;

    public function __construct(
        private readonly DeclarationCache $declarationCache,
        private readonly CorpusFiles $corpusFiles,
        private readonly ProjectPath $projectPath = new ProjectPath(),
    ) {}

    public function reset(): void
    {
        $this->entries = [];
        $this->unsettled = [];
        $this->cacheKey = null;
        $this->isDirty = false;
        $this->loadedCount = 0;
    }

    /**
     * A null key means no caching for this run — the index still works, it just starts and
     * ends empty.
     */
    public function load(?string $cacheKey): void
    {
        if ($cacheKey === null || $cacheKey === $this->cacheKey) {
            return;
        }

        $this->cacheKey = $cacheKey;
        $this->entries = $this->declarationCache->load($cacheKey);
        $this->unsettled = [];
        $this->isDirty = false;
        $this->loadedCount = count($this->entries);
    }

    /**
     * What this file declares: from the cache when its stat digest or its bytes still
     * match, otherwise from `$parse`.
     *
     * A file that cannot be read is not remembered — a failed read leaves size and
     * timestamps untouched, so an empty entry written from one would be reused for every
     * later run and quietly take the file out of collision detection.
     *
     * @param  callable(string): (array{names: list<string>, classes: list<ClassDeclaration>}|null)  $parse
     * @return FileDeclarations
     */
    public function forFile(string $filePath, callable $parse): array
    {
        $key = $this->projectPath->relative($filePath);
        $digest = $this->corpusFiles->digestOf($filePath);
        $cached = $this->entries[$key] ?? null;

        if ($cached !== null && $digest !== null && $cached['digest'] === $digest) {
            return $cached;
        }

        $contentHash = $this->corpusFiles->contentHashOf($filePath);

        if ($contentHash === null) {
            return ['digest' => '', 'contentHash' => '', 'names' => [], 'classes' => []];
        }

        if ($cached !== null && $cached['contentHash'] === $contentHash) {
            return $this->remember($filePath, [...$cached, 'digest' => $digest ?? '']);
        }

        $parsed = $parse($filePath);

        if ($parsed === null) {
            return ['digest' => '', 'contentHash' => '', 'names' => [], 'classes' => []];
        }

        return $this->remember($filePath, [
            'digest' => $digest ?? '',
            'contentHash' => $contentHash,
            'names' => $parsed['names'],
            'classes' => $parsed['classes'],
        ]);
    }

    /**
     * A digest of what the given files declare, from the entries `forFile()` produced for
     * them this run. It is all the scan's decisions depend on inside the corpus: an edit that
     * declares nothing new, such as a method body, leaves it alone.
     *
     * @param  list<string>  $filePaths
     */
    public function declarationsDigestOf(array $filePaths): string
    {
        $context = hash_init('xxh128');

        foreach ($filePaths as $filePath) {
            $key = $this->projectPath->relative($filePath);
            $entry = $this->entries[$key] ?? null;

            hash_update($context, $key . "\0");

            if ($entry === null) {
                hash_update($context, "unread\n");

                continue;
            }

            hash_update($context, implode("\0", $entry['names']) . "\n");

            foreach ($entry['classes'] as $class) {
                hash_update($context, $class->fqcn . "\0" . ($class->parentFqcn ?? '') . "\0" . ($class->isAbstract ? '1' : '0') . "\n");
            }
        }

        return hash_final($context);
    }

    /**
     * @param  list<string>  $filePaths  the corpus as it stands, so a deleted file does not linger
     */
    public function store(array $filePaths): void
    {
        if ($this->cacheKey === null) {
            return;
        }

        $entries = [];

        foreach ($filePaths as $filePath) {
            $key = $this->projectPath->relative($filePath);
            $entry = $this->entries[$key] ?? null;

            if ($entry === null || $entry['digest'] === '' || isset($this->unsettled[$key])) {
                continue;
            }

            $entries[$key] = $entry;
        }

        // Nothing parsed and nothing dropped means the file on disk already says this.
        if (! $this->isDirty && count($entries) === $this->loadedCount) {
            return;
        }

        $this->declarationCache->store($this->cacheKey, $entries);

        $this->isDirty = false;
        $this->loadedCount = count($entries);
    }

    /**
     * @param  FileDeclarations  $entry
     * @return FileDeclarations
     */
    private function remember(string $filePath, array $entry): array
    {
        $key = $this->projectPath->relative($filePath);

        $this->entries[$key] = $entry;
        $this->isDirty = true;

        if ($entry['digest'] === '' || ! $this->corpusFiles->isFileSettled($filePath)) {
            $this->unsettled[$key] = true;
        }

        return $entry;
    }
}

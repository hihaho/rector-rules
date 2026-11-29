<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Rector\NamingClasses\Support;

use Composer\InstalledVersions;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Throwable;

/**
 * Identifies the code that produced a cached scan.
 *
 * A corpus digest says nothing about the two things outside the corpus that change what the
 * scan decides: the installed packages, because the candidate test reflects over a parent
 * class, and this package's own rules. Both are folded in here, as nothing but versions and
 * file contents, so the fingerprint is the same on every machine that installed the same lock.
 *
 * Null means this process cannot identify itself, and the caller must then skip caching
 * rather than write an entry nothing can invalidate.
 *
 * @internal not public API; may change in any release
 *
 * @see \Hihaho\RectorRules\Tests\Rector\NamingClasses\Support\PackageFingerprintTest
 */
final class PackageFingerprint
{
    private ?string $resolved = null;

    private bool $isResolved = false;

    /**
     * @param  list<array<mixed>>|null  $installedPackages  `InstalledVersions::getAllRawData()`, by default
     * @param  string|null  $sourceDirectory  this package's `src/`, by default
     */
    public function __construct(
        private readonly ?array $installedPackages = null,
        private readonly ?string $sourceDirectory = null,
    ) {}

    public function resolve(): ?string
    {
        if ($this->isResolved) {
            return $this->resolved;
        }

        $this->isResolved = true;

        try {
            $versions = $this->installedVersions();
            $ownVersion = $versions['hihaho/rector-rules'] ?? null;

            // `InstalledVersions` freezes its reference at install time, so on a `dev-*` or
            // path install the version alone never moves when the scan's logic changes —
            // hence the digest of this package's own sources alongside it.
            $this->resolved = $ownVersion === null
                ? null
                : $ownVersion . '@' . hash('xxh128', serialize($versions)) . '@' . $this->ruleSourceDigest();
        } catch (Throwable) {
            $this->resolved = null;
        }

        return $this->resolved;
    }

    /**
     * Every installed package's version and reference, by name. Not the rest of what Composer
     * records: an install path is where this checkout happens to live, and a cache restored
     * into another checkout of the same lock file must still match.
     *
     * @return array<string, string>
     */
    private function installedVersions(): array
    {
        $versions = [];

        foreach ($this->installedPackages ?? InstalledVersions::getAllRawData() as $installed) {
            $packages = is_array($installed) && is_array($installed['versions'] ?? null) ? $installed['versions'] : [];

            foreach ($packages as $name => $package) {
                if (! is_array($package)) {
                    continue;
                }

                $versions[(string) $name] = $this->stringOf($package['version'] ?? null) . '@' . $this->stringOf($package['reference'] ?? null);
            }
        }

        ksort($versions);

        return $versions;
    }

    /**
     * This package's sources, by path inside the package and by content, so neither where it
     * is installed nor when its files were written changes the digest.
     */
    private function ruleSourceDigest(): string
    {
        $sourceDirectory = rtrim($this->sourceDirectory ?? dirname(__DIR__, 3), '/\\');
        $parts = [];

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($sourceDirectory, FilesystemIterator::SKIP_DOTS),
        );

        foreach ($iterator as $fileInfo) {
            if (! $fileInfo instanceof SplFileInfo || $fileInfo->getExtension() !== 'php') {
                continue;
            }

            $pathname = $fileInfo->getPathname();
            $contentHash = hash_file('xxh128', $pathname);

            $parts[] = str_replace('\\', '/', substr($pathname, strlen($sourceDirectory))) . '|' . ($contentHash === false ? '' : $contentHash);
        }

        sort($parts);

        return hash('xxh128', implode("\n", $parts));
    }

    private function stringOf(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }
}

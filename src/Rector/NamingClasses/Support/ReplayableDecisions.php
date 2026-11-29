<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Rector\NamingClasses\Support;

use Closure;

/**
 * Decides whether stored decisions may be replayed in this run.
 *
 * The decisions key covers what the corpus declares, not whether Rector's parser can still
 * read a file. A fresh scan accepts a rename only for a file the parser can read, and an
 * edit into syntax that PHP knows and the parser does not changes no declaration. Replaying
 * such a decision would rewrite the references to a class whose own file Rector never
 * processes, so the class would keep its name.
 *
 * @internal not public API; may change in any release
 *
 * @phpstan-import-type Decisions from ScanCache
 */
final readonly class ReplayableDecisions
{
    /**
     * @param  Closure(string): bool  $parses  whether Rector's parser can read the file
     */
    public function __construct(private Closure $parses) {}

    /**
     * The decisions, or null when the file of an accepted rename no longer parses: a miss,
     * so the corpus is scanned again.
     *
     * @param  Decisions|null  $decisions
     * @return Decisions|null
     */
    public function filter(?array $decisions): ?array
    {
        if ($decisions === null) {
            return null;
        }

        foreach (array_unique(array_column($decisions['accepted'], 'path')) as $path) {
            if (! ($this->parses)($path)) {
                return null;
            }
        }

        return $decisions;
    }
}

<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\Article;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * @param Builder<Article> $query
 * @param list<int|null> $nullable
 * @param list<string> $strings
 * @param list<int|string> $keys
 * @param list<int>|null $maybe
 * @param Collection<int, string> $names
 */
function skip_unproven_values(Builder $query, array $untyped, array $nullable, array $strings, array $keys, ?array $maybe, Collection $names, Collection $raw, $unknown): void
{
    $query->whereIn('id', $untyped);
    $query->whereIn('id', $nullable);
    $query->whereIn('id', $strings);
    $query->whereIn('id', $keys);
    $query->whereIn('id', $maybe);
    $query->whereIn('id', $names);
    $query->whereIn('id', $raw);
    $query->whereIn('id', $unknown);
    $query->whereIn('id', ['1', '2']);
    $query->whereIn('id', [1, null]);
    $query->whereIn('id', [1.5]);
    $query->whereIn('id', [true]);
    $query->whereIn('id', []);
    $query->whereIn('id', [[1], [2]]);
}

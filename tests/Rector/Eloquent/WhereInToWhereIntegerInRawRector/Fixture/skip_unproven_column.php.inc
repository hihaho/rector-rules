<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\Article;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Expression;

/**
 * @param Builder<Article> $query
 * @param list<int> $ids
 */
function skip_unproven_column(Builder $query, array $ids, string $dynamic): void
{
    $query->whereIn('reference', $ids);
    $query->whereIn('legacy_id', $ids);
    $query->whereIn('unknown', $ids);
    $query->whereIn('comments.id', $ids);
    $query->whereIn('meta->id', $ids);
    $query->whereIn($dynamic, $ids);
    $query->whereIn(new Expression('id'), $ids);
}

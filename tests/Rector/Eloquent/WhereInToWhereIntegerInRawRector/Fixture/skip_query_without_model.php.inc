<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\Article;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * @param Builder<Article> $query
 * @param list<int> $ids
 */
function skip_query_without_model(Builder $query, QueryBuilder $base, Builder $untyped, array $ids): void
{
    $base->whereIn('id', $ids);
    $untyped->whereIn('id', $ids);
    $query->toBase()->whereIn('id', $ids);
    $query->from('comments')->whereIn('id', $ids);
}

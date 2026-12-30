<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\Article;
use Illuminate\Database\Eloquent\Builder;

/**
 * @param Builder<Article> $query
 * @param list<int> $ids
 */
function skip_unpacked_and_callable(Builder $query, array $ids): void
{
    $query->whereIn('id', ...$ids);
    $query->whereIn(...);
}

<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\Article;
use Illuminate\Database\Eloquent\Builder;

/**
 * @param Builder<Article> $query
 */
function skip_subquery(Builder $query, Builder $subquery): void
{
    $query->whereIn('id', $subquery);
    $query->whereIn('id', fn ($inner) => $inner->select('id')->from('articles'));
}

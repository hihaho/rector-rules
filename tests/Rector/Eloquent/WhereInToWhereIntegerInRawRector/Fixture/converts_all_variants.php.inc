<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\Article;
use Illuminate\Database\Eloquent\Builder;

/**
 * @param Builder<Article> $query
 * @param list<int> $ids
 */
function converts_all_variants(Builder $query, array $ids): void
{
    $query->whereIn('id', $ids);
    $query->orWhereIn('id', $ids);
    $query->whereNotIn('id', $ids);
    $query->orWhereNotIn('id', $ids);
    $query->WHEREIN('id', $ids);
}

?>
-----
<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\Article;
use Illuminate\Database\Eloquent\Builder;

/**
 * @param Builder<Article> $query
 * @param list<int> $ids
 */
function converts_all_variants(Builder $query, array $ids): void
{
    $query->whereIntegerInRaw('id', $ids);
    $query->orWhereIntegerInRaw('id', $ids);
    $query->whereIntegerNotInRaw('id', $ids);
    $query->orWhereIntegerNotInRaw('id', $ids);
    $query->whereIntegerInRaw('id', $ids);
}

?>

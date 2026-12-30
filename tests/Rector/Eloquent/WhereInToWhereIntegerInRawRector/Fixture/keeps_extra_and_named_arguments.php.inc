<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\Article;
use Illuminate\Database\Eloquent\Builder;

/**
 * @param Builder<Article> $query
 * @param list<int> $ids
 */
function keeps_extra_and_named_arguments(Builder $query, array $ids): void
{
    $query->whereIn('id', $ids, 'or', true);
    $query->whereIn(values: $ids, column: 'id');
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
function keeps_extra_and_named_arguments(Builder $query, array $ids): void
{
    $query->whereIntegerInRaw('id', $ids, 'or', true);
    $query->whereIntegerInRaw(values: $ids, column: 'id');
}

?>

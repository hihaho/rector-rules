<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\Article;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * @param Builder<Article> $query
 * @param Collection<int, int> $ids
 */
function converts_integer_values(Builder $query, Collection $ids): void
{
    $query->whereIn('id', $ids);
    $query->whereIn('id', [1, 2, 3]);
}

?>
-----
<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\Article;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * @param Builder<Article> $query
 * @param Collection<int, int> $ids
 */
function converts_integer_values(Builder $query, Collection $ids): void
{
    $query->whereIntegerInRaw('id', $ids);
    $query->whereIntegerInRaw('id', [1, 2, 3]);
}

?>

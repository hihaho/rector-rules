<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\Article;
use Illuminate\Database\Eloquent\Builder;

/**
 * @param Builder<Article> $query
 * @param list<int> $ids
 */
function converts_nullable_and_constant_column(Builder $query, array $ids): void
{
    $query->whereIn('editor_id', $ids);
    $query->whereIn(Article::AUTHOR_ID, $ids);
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
function converts_nullable_and_constant_column(Builder $query, array $ids): void
{
    $query->whereIntegerInRaw('editor_id', $ids);
    $query->whereIntegerInRaw(Article::AUTHOR_ID, $ids);
}

?>

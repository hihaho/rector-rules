<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\Article;
use Illuminate\Database\Eloquent\Builder;

/**
 * @param Builder<Article> $query
 * @param list<int> $ids
 */
function converts_forwarded_chain(Builder $query, array $ids): void
{
    $query->orderBy('id')->whereNull('reference')->whereIn('id', $ids)->get();
    $query->where('active', true)->whereIn('id', $ids);
    $query->whereIn('id', $ids)->orWhereNotIn('author_id', $ids);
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
function converts_forwarded_chain(Builder $query, array $ids): void
{
    $query->orderBy('id')->whereNull('reference')->whereIntegerInRaw('id', $ids)->get();
    $query->where('active', true)->whereIntegerInRaw('id', $ids);
    $query->whereIntegerInRaw('id', $ids)->orWhereIntegerNotInRaw('author_id', $ids);
}

?>

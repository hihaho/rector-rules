<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\Article;
use Illuminate\Database\Eloquent\Builder;

/**
 * @param Builder<Article>|null $query
 * @param list<int> $ids
 */
function converts_nullsafe_call(?Builder $query, array $ids): void
{
    $query?->whereIn('id', $ids);
}

?>
-----
<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\Article;
use Illuminate\Database\Eloquent\Builder;

/**
 * @param Builder<Article>|null $query
 * @param list<int> $ids
 */
function converts_nullsafe_call(?Builder $query, array $ids): void
{
    $query?->whereIntegerInRaw('id', $ids);
}

?>

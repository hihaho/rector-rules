<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\ArticleBuilder;

/**
 * @param list<int> $ids
 */
function skip_overridden_where_in(ArticleBuilder $query, array $ids): void
{
    $query->whereIn('id', $ids);
}

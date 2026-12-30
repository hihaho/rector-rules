<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\Article;
use Illuminate\Database\Eloquent\Collection;

/**
 * @param Collection<int, Article> $articles
 * @param list<int> $ids
 */
function skip_collection_receiver(Collection $articles, array $ids, $unknown): void
{
    $articles->whereIn('id', $ids);
    $unknown->whereIn('id', $ids);
}

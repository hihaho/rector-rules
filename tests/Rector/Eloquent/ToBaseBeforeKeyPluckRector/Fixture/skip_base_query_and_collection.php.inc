<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\Article;
use Illuminate\Database\Eloquent\Collection;

/**
 * @param Collection<int, Article> $articles
 */
function skip_base_query_and_collection(Collection $articles, $unknown): void
{
    $ids = Article::query()->toBase()->pluck('id');
    $ids = $articles->pluck('id');
    $ids = $unknown->pluck('id');
}

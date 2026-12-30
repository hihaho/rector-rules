<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\Article;

function skip_after_query_callback(): void
{
    $ids = Article::query()->afterQuery(fn ($ids) => $ids->reverse())->pluck('id');
}

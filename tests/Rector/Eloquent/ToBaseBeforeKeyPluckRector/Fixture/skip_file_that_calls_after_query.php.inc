<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\Article;

function skip_callback_added_before_the_chain(): void
{
    $query = Article::query();
    $query->afterQuery(fn ($ids) => $ids->reverse());

    $ids = $query->pluck('id');
}

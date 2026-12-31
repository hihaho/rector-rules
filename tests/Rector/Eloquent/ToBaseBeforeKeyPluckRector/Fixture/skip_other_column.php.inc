<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\Article;

function skip_other_column(string $column): void
{
    $titles = Article::query()->pluck('title');
    $titles = Article::query()->pluck('title', 'id');
    $values = Article::query()->pluck($column);
    $ids = Article::query()->pluck('comments.id');
}

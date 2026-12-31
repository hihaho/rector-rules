<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\Article;

function skip_chain_after_nullsafe(): void
{
    $year = Article::query()->first()?->published_at->year;
    $date = Article::query()->first()?->published_at->format('Y');
    $option = Article::query()->first()?->options['color'];
}

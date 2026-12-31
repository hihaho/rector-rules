<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\Article;

function skip_first_that_fails_without_row(): void
{
    $title = Article::query()->first()->title;
}

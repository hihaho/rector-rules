<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\Article;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * @param Collection<int, Article> $articles
 */
function skip_collection_and_unknown(Collection $articles, Builder $query, $unknown): void
{
    $title = $articles->first()?->title;
    $title = $query->first()?->title;
    $title = $unknown->first()?->title;
}

<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\Article;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @param BelongsToMany<Article, Model> $articles
 * @param HasOne<Article, Model> $latest
 */
function skip_relation_with_join(BelongsToMany $articles, HasOne $latest): void
{
    $title = $articles->first()?->title;
    $title = $articles->where('active', true)->first()?->title;
    $title = $latest->first()?->title;
}
